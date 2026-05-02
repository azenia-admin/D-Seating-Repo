/**
 * Builds minimal Konva JSON for row/table groups so the existing Konva seat-map viewer can render
 * layouts authored in the React floor planner (coordinates in feet → px via FOOT_TO_PX).
 */
import type { FurnitureItem } from './types/furniture';
import { DEFAULT_CHAIR_SIZE_FEET } from './constants';
import { formatLabel } from './lib/labelFormat';

const FOOT_TO_PX = 10;
const SEAT_FILL = '#e0f2fe';
const SEAT_STROKE = '#3b82f6';

function seatCircle(radiusPx: number) {
    return {
        attrs: {
            x: 0,
            y: 0,
            radius: radiusPx,
            fill: SEAT_FILL,
            stroke: SEAT_STROKE,
            strokeWidth: 1.5,
            name: 'seat',
        },
        className: 'Circle',
    };
}

function seatLabelText(text: string): Record<string, unknown> {
    return {
        attrs: {
            x: -12,
            y: -9,
            width: 24,
            height: 18,
            text,
            fontSize: 12,
            fontStyle: 'bold',
            fill: '#111827',
            stroke: '#ffffff',
            strokeWidth: 0.45,
            align: 'center',
            verticalAlign: 'middle',
            listening: false,
            name: 'seat-label',
        },
        className: 'Text',
    };
}

function rowAxisLabelText(text: string, x = 0, y = 0): Record<string, unknown> {
    return {
        attrs: {
            x: x - 24,
            y: y - 10,
            width: 48,
            height: 20,
            text,
            fontSize: 12,
            fontStyle: 'bold',
            fill: '#0f172a',
            align: 'center',
            verticalAlign: 'middle',
            listening: false,
            name: 'row-axis-label',
        },
        className: 'Text',
    };
}

function tableLabelText(text: string): Record<string, unknown> {
    return {
        attrs: {
            x: -30,
            y: -10,
            width: 60,
            height: 20,
            text,
            fontSize: 12,
            fontStyle: 'bold',
            fill: '#0f172a',
            align: 'center',
            verticalAlign: 'middle',
            listening: false,
            name: 'table-label',
        },
        className: 'Text',
    };
}

function seatUnit(localX: number, localY: number, radiusPx: number, rotationDeg: number, seatLabel?: string) {
    const children: Record<string, unknown>[] = [seatCircle(radiusPx)];
    if (typeof seatLabel === 'string' && seatLabel.trim() !== '') {
        children.push(seatLabelText(seatLabel.trim()));
    }
    return {
        attrs: {
            x: localX,
            y: localY,
            name: 'seat-unit',
            rotation: rotationDeg,
        },
        className: 'Group',
        children,
    };
}

function normalizePositiveInt(value: number | null | undefined, fallback: number): number {
    const n = Number(value);
    if (!Number.isFinite(n)) return fallback;
    return Math.max(1, Math.floor(n));
}

function readSectionLabel(item: FurnitureItem): string {
    const ext = item as FurnitureItem & { sectionLabel?: string | null };
    const raw = ext.section_label ?? ext.sectionLabel;
    return typeof raw === 'string' ? raw.trim() : '';
}

function sortRowChairs(row: FurnitureItem, chairs: FurnitureItem[]): FurnitureItem[] {
    const rowCenterX = row.x + row.width / 2;
    const rowCenterY = row.y + row.height / 2;
    const rowRad = ((row.rotation || 0) * Math.PI) / 180;
    const cosUn = Math.cos(-rowRad);
    const sinUn = Math.sin(-rowRad);
    const seatDir = row.seat_label_dir || 'ltr';
    const sortDir = seatDir === 'rtl' ? -1 : 1;

    return [...chairs].sort((a, b) => {
        const aRx = (a.x + a.width / 2) - rowCenterX;
        const aRy = (a.y + a.height / 2) - rowCenterY;
        const bRx = (b.x + b.width / 2) - rowCenterX;
        const bRy = (b.y + b.height / 2) - rowCenterY;
        const aAlong = aRx * cosUn - aRy * sinUn;
        const bAlong = bRx * cosUn - bRy * sinUn;
        return (aAlong - bAlong) * sortDir;
    });
}

export function buildKonvaChildrenFromReactFurniture(
    furniture: FurnitureItem[],
    _roomWidth: number,
    _roomHeight: number,
): Record<string, unknown>[] {
    const rows = furniture.filter((f) => f.type === 'row');
    const children: Record<string, unknown>[] = [];
    const rowLabelMap = new Map<string, string>();

    const labelRows = rows.filter((r) => r.row_label_enabled && typeof r.id === 'string' && r.id !== '');
    if (labelRows.length > 0) {
        // Match GridCanvas: row labels are independent per section.
        const buckets = new Map<string, FurnitureItem[]>();
        for (const row of labelRows) {
            const section = readSectionLabel(row);
            const key = section !== '' ? section : '__default__';
            const list = buckets.get(key) ?? [];
            list.push(row);
            buckets.set(key, list);
        }

        buckets.forEach((bucketRows) => {
            if (bucketRows.length === 0) return;

            const fmt = bucketRows[0]?.row_label_format || 'numbers';
            const startAt = normalizePositiveInt(bucketRows[0]?.row_label_start_at ?? 1, 1);
            const dir = bucketRows[0]?.row_label_direction || 'ltr';

            const sortedRows = [...bucketRows].sort((a, b) => {
                const ay = a.y + a.height / 2;
                const by = b.y + b.height / 2;
                const diff = ay - by;
                if (Math.abs(diff) > 0.5) return diff;
                return (a.x + a.width / 2) - (b.x + b.width / 2);
            });

            if (dir === 'rtl') sortedRows.reverse();
            sortedRows.forEach((row, i) => {
                rowLabelMap.set(row.id, formatLabel(startAt + i, fmt));
            });
        });
    }

    for (const row of rows) {
        if (!row.group_id) {
            continue;
        }
        const chairs = furniture.filter((f) => f.type === 'chair' && f.group_id === row.group_id);
        if (chairs.length === 0) {
            continue;
        }

        const sorted = sortRowChairs(row, chairs);

        const rPx = ((sorted[0]?.width ?? DEFAULT_CHAIR_SIZE_FEET) / 2) * FOOT_TO_PX;

        const gx = row.x * FOOT_TO_PX;
        const gy = row.y * FOOT_TO_PX;

        const seatFmt = row.seat_label_format || 'numbers';
        const seatStartAt = normalizePositiveInt(row.seat_label_start_at ?? 1, 1);
        const seatDir = row.seat_label_dir || 'ltr';
        const seatLabelEnabled = row.seat_label_enabled === true;

        const seatUnits = sorted.map((chair, index) => {
            const cx = (chair.x + chair.width / 2) * FOOT_TO_PX;
            const cy = (chair.y + chair.height / 2) * FOOT_TO_PX;
            const localX = cx - gx;
            const localY = cy - gy;
            const labelIndex = seatDir === 'rtl'
                ? (seatStartAt + sorted.length - 1 - index)
                : (seatStartAt + index);
            const seatLabel = seatLabelEnabled ? formatLabel(labelIndex, seatFmt) : undefined;
            return seatUnit(localX, localY, rPx, chair.rotation ?? 0, seatLabel);
        });

        const ticketTypeId =
            typeof row.ticket_type === 'string' && row.ticket_type.length === 36
                ? row.ticket_type
                : typeof row.category === 'string' && row.category.length === 36
                  ? row.category
                  : undefined;

        const rowChildren: Record<string, unknown>[] = [...seatUnits];
        const rowLabel = rowLabelMap.get(row.id);
        if (rowLabel) {
            const pos = row.row_label_position || 'both';
            // Push row-axis labels slightly farther from end seats for readability.
            const labelOffset = 2.1;
            const center = (c: FurnitureItem): { x: number; y: number } => ({
                x: c.x + c.width / 2,
                y: c.y + c.height / 2,
            });

            if (sorted.length >= 2) {
                const fc = center(sorted[0]);
                const sc = center(sorted[1]);
                const lc = center(sorted[sorted.length - 1]);
                const sl = center(sorted[sorted.length - 2]);

                const leftDx = fc.x - sc.x;
                const leftDy = fc.y - sc.y;
                const leftLen = Math.hypot(leftDx, leftDy) || 1;
                const leftPt = {
                    x: fc.x + (leftDx / leftLen) * labelOffset,
                    y: fc.y + (leftDy / leftLen) * labelOffset,
                };

                const rightDx = lc.x - sl.x;
                const rightDy = lc.y - sl.y;
                const rightLen = Math.hypot(rightDx, rightDy) || 1;
                const rightPt = {
                    x: lc.x + (rightDx / rightLen) * labelOffset,
                    y: lc.y + (rightDy / rightLen) * labelOffset,
                };

                if (pos === 'left' || pos === 'both') {
                    rowChildren.push(rowAxisLabelText(rowLabel, leftPt.x * FOOT_TO_PX - gx, leftPt.y * FOOT_TO_PX - gy));
                }
                if (pos === 'right' || pos === 'both') {
                    rowChildren.push(rowAxisLabelText(rowLabel, rightPt.x * FOOT_TO_PX - gx, rightPt.y * FOOT_TO_PX - gy));
                }
            } else if (sorted.length === 1) {
                const c = center(sorted[0]);
                const rowRad = ((row.rotation || 0) * Math.PI) / 180;
                const cosR = Math.cos(rowRad);
                const sinR = Math.sin(rowRad);

                if (pos === 'left' || pos === 'both') {
                    rowChildren.push(
                        rowAxisLabelText(
                            rowLabel,
                            (c.x - cosR * labelOffset) * FOOT_TO_PX - gx,
                            (c.y - sinR * labelOffset) * FOOT_TO_PX - gy,
                        ),
                    );
                }
                if (pos === 'right' || pos === 'both') {
                    rowChildren.push(
                        rowAxisLabelText(
                            rowLabel,
                            (c.x + cosR * labelOffset) * FOOT_TO_PX - gx,
                            (c.y + sinR * labelOffset) * FOOT_TO_PX - gy,
                        ),
                    );
                }
            }
        }

        children.push({
            attrs: {
                x: gx,
                y: gy,
                rotation: row.rotation ?? 0,
                id: row.id,
                objectType: 'row',
                draggable: true,
                name: 'seating-row',
                seats: sorted.length,
                ticket_type: ticketTypeId ?? null,
                seatFill: SEAT_FILL,
                seatStroke: SEAT_STROKE,
            },
            className: 'Group',
            children: rowChildren,
        });
    }

    // Tables: optional minimal representation (chairs only — table body omitted for brevity)
    const tables = furniture.filter((f) => f.type === 'table' && f.group_id);
    for (const table of tables) {
        const tChairs = furniture.filter((f) => f.type === 'chair' && f.group_id === table.group_id);
        if (tChairs.length === 0) {
            continue;
        }
        const gx = table.x * FOOT_TO_PX;
        const gy = table.y * FOOT_TO_PX;
        const rPx = ((tChairs[0]?.width ?? DEFAULT_CHAIR_SIZE_FEET) / 2) * FOOT_TO_PX;
        const ticketTypeId =
            typeof table.ticket_type === 'string' && table.ticket_type.length === 36
                ? table.ticket_type
                : typeof table.category === 'string' && table.category.length === 36
                  ? table.category
                  : undefined;

        const seatStartAt = normalizePositiveInt(table.seat_label_start ?? 1, 1);
        const seatDir = table.seat_label_direction || 'clockwise';
        const clockwise = seatDir !== 'counterclockwise';
        const sortedChairs = [...tChairs].sort((a, b) => {
            const acx = a.x + a.width / 2;
            const acy = a.y + a.height / 2;
            const bcx = b.x + b.width / 2;
            const bcy = b.y + b.height / 2;
            const angleA = Math.atan2(acy - (table.y + table.height / 2), acx - (table.x + table.width / 2));
            const angleB = Math.atan2(bcy - (table.y + table.height / 2), bcx - (table.x + table.width / 2));
            return angleA - angleB;
        });

        const chairNodes = sortedChairs.map((chair, index) => {
            const cx = (chair.x + chair.width / 2) * FOOT_TO_PX;
            const cy = (chair.y + chair.height / 2) * FOOT_TO_PX;
            const labelOffset = clockwise ? index : (sortedChairs.length - 1 - index);
            const seatLabel = formatLabel(seatStartAt + labelOffset, 'numbers');
            return {
                attrs: {
                    x: cx - gx,
                    y: cy - gy,
                    name: 'seat-unit',
                    rotation: chair.rotation ?? 0,
                },
                className: 'Group',
                children: [seatCircle(rPx), seatLabelText(seatLabel)],
            };
        });

        const tableName = typeof table.table_label === 'string' ? table.table_label.trim() : '';
        const showTableLabel = (table.table_label_visible ?? true) && tableName !== '';
        const tableChildren: Record<string, unknown>[] = [
            {
                attrs: { name: 'table-chairs' },
                className: 'Group',
                children: chairNodes,
            },
        ];
        if (showTableLabel) {
            tableChildren.push(tableLabelText(tableName));
        }

        const tableGroup = {
            attrs: {
                x: gx,
                y: gy,
                rotation: table.rotation ?? 0,
                id: table.id,
                objectType: 'table',
                draggable: true,
                name: 'table-circle',
                ticket_type: ticketTypeId ?? null,
                chairs: tChairs.length,
            },
            className: 'Group',
            children: tableChildren,
        };
        children.push(tableGroup);
    }

    const decorations = furniture.filter((f) => f.type === 'shape' || f.type === 'text');
    for (const dec of decorations) {
        const gx = dec.x * FOOT_TO_PX;
        const gy = dec.y * FOOT_TO_PX;
        const wPx = dec.width * FOOT_TO_PX;
        const hPx = dec.height * FOOT_TO_PX;
        const rot = dec.rotation ?? 0;
        const fill =
            typeof (dec as { shape_fill?: string }).shape_fill === 'string' &&
            (dec as { shape_fill?: string }).shape_fill
                ? String((dec as { shape_fill?: string }).shape_fill)
                : '#e2e8f0';
        const stroke =
            typeof (dec as { shape_stroke?: string }).shape_stroke === 'string' &&
            (dec as { shape_stroke?: string }).shape_stroke
                ? String((dec as { shape_stroke?: string }).shape_stroke)
                : '#64748b';

        if (dec.type === 'text') {
            const txt =
                typeof (dec as { text_content?: string }).text_content === 'string' &&
                (dec as { text_content?: string }).text_content?.trim() !== ''
                    ? String((dec as { text_content?: string }).text_content).trim()
                    : 'Text';
            const ext = dec as {
                text_color?: string | null;
                text_background_color?: string | null;
                text_size_ratio?: number | null;
            };
            const fill =
                typeof ext.text_color === 'string' && ext.text_color.trim() !== '' ? ext.text_color.trim() : '#0f172a';
            const bg =
                typeof ext.text_background_color === 'string' && ext.text_background_color.trim() !== ''
                    ? ext.text_background_color.trim()
                    : null;
            const ratio =
                typeof ext.text_size_ratio === 'number' && Number.isFinite(ext.text_size_ratio)
                    ? Math.min(1.4, Math.max(0.15, ext.text_size_ratio))
                    : 0.55;
            const fontSize = Math.max(6, Math.min(hPx * 1.2, hPx * ratio));

            const groupChildren: Record<string, unknown>[] = [];
            if (bg) {
                groupChildren.push({
                    className: 'Rect',
                    attrs: {
                        x: 0,
                        y: 0,
                        width: wPx,
                        height: hPx,
                        fill: bg,
                        cornerRadius: Math.min(wPx, hPx) * 0.06,
                        listening: false,
                    },
                });
            }
            groupChildren.push({
                className: 'Text',
                attrs: {
                    text: txt,
                    x: 0,
                    y: 0,
                    width: wPx,
                    height: hPx,
                    fontSize,
                    fill,
                    fontFamily: 'system-ui, -apple-system, Segoe UI, sans-serif',
                    align: 'center',
                    verticalAlign: 'middle',
                    wrap: 'word',
                    listening: false,
                },
            });

            children.push({
                attrs: {
                    x: gx,
                    y: gy,
                    rotation: rot,
                    id: dec.id,
                    objectType: 'floor-text',
                    draggable: false,
                    name: 'floor-label',
                },
                className: 'Group',
                children: groupChildren,
            });
            continue;
        }

        const kind = (dec as { shape_kind?: string }).shape_kind || 'square';
        let shapeChild: Record<string, unknown>;

        if (kind === 'circle') {
            const r = (Math.min(wPx, hPx) / 2) * 0.92;
            shapeChild = {
                className: 'Circle',
                attrs: {
                    x: wPx / 2,
                    y: hPx / 2,
                    radius: r,
                    fill,
                    stroke,
                    strokeWidth: 1.5,
                    listening: false,
                },
            };
        } else if (kind === 'triangle') {
            shapeChild = {
                className: 'Line',
                attrs: {
                    points: [wPx / 2, hPx * 0.08, wPx * 0.92, hPx * 0.92, wPx * 0.08, hPx * 0.92],
                    closed: true,
                    fill,
                    stroke,
                    strokeWidth: 1.5,
                    listening: false,
                },
            };
        } else {
            shapeChild = {
                className: 'Rect',
                attrs: {
                    x: wPx * 0.04,
                    y: hPx * 0.04,
                    width: wPx * 0.92,
                    height: hPx * 0.92,
                    cornerRadius: Math.min(wPx, hPx) * 0.06,
                    fill,
                    stroke,
                    strokeWidth: 1.5,
                    listening: false,
                },
            };
        }

        children.push({
            attrs: {
                x: gx,
                y: gy,
                rotation: rot,
                id: dec.id,
                objectType: 'floor-shape',
                draggable: false,
                name: 'floor-shape',
            },
            className: 'Group',
            children: [shapeChild],
        });
    }

    return children;
}
