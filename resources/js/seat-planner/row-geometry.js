import Konva from 'konva';
import { store } from './store.js';
import { FOOT_TO_PX, SEAT_FILL, SEAT_STROKE } from './constants.js';
import { attachSeatTooltips } from './seat-tooltips.js';
import { formatIndexedLabel, normalizeLabelType } from './seat-label-formats.js';

/** Attrs that require a full row geometry / label redraw */
export const ROW_REBUILD_KEYS = new Set([
    'seats',
    'seatSpacing',
    'curve',
    'chairWidthFt',
    'chairDepthFt',
    'seatShape',
    'seatFill',
    'seatStroke',
    'seatStrokeWidth',
    'seatRotationDeg',
    'rowLabelEnabled',
    'rowLabelType',
    'rowStart',
    'rowLabelReverse',
    'rowLabelPosition',
    'rowDisplayedType',
    'seatLabelEnabled',
    'seatLabelType',
    'seatStart',
    'seatLabelReverse',
    'seatDisplayedType',
    'sectionLabel',
]);

const DEFAULT_CHAIR_W_FT = 1.6;
const DEFAULT_CHAIR_D_FT = 1.6;

export function applyDefaultRowAttrs(group) {
    if (group.getAttr('chairWidthFt') == null) {
        group.setAttr('chairWidthFt', DEFAULT_CHAIR_W_FT);
    }
    if (group.getAttr('chairDepthFt') == null) {
        group.setAttr('chairDepthFt', DEFAULT_CHAIR_D_FT);
    }
    if (group.getAttr('seatShape') == null) {
        group.setAttr('seatShape', 'circle');
    }
    if (group.getAttr('seatFill') == null) {
        group.setAttr('seatFill', SEAT_FILL);
    }
    if (group.getAttr('seatStroke') == null) {
        group.setAttr('seatStroke', SEAT_STROKE);
    }
    if (group.getAttr('seatStrokeWidth') == null) {
        group.setAttr('seatStrokeWidth', 1.5);
    }
    if (group.getAttr('seatRotationDeg') == null) {
        group.setAttr('seatRotationDeg', 0);
    }
    if (group.getAttr('rowLabelEnabled') == null) {
        group.setAttr('rowLabelEnabled', true);
    }
    if (group.getAttr('rowLabelType') == null) {
        group.setAttr('rowLabelType', 'numeric');
    } else if (group.getAttr('rowLabelType') === 'alpha') {
        group.setAttr('rowLabelType', 'alpha_upper');
    }
    if (group.getAttr('rowStart') == null) {
        group.setAttr('rowStart', 1);
    }
    if (group.getAttr('rowLabelReverse') == null) {
        group.setAttr('rowLabelReverse', false);
    }
    if (group.getAttr('rowLabelPosition') == null) {
        group.setAttr('rowLabelPosition', 4);
    }
    if (group.getAttr('rowDisplayedType') == null) {
        group.setAttr('rowDisplayedType', 'row');
    }
    if (group.getAttr('seatLabelEnabled') == null) {
        group.setAttr('seatLabelEnabled', false);
    }
    if (group.getAttr('seatLabelType') == null) {
        group.setAttr('seatLabelType', 'numeric');
    } else if (group.getAttr('seatLabelType') === 'alpha') {
        group.setAttr('seatLabelType', 'alpha_upper');
    }
    if (group.getAttr('seatStart') == null) {
        group.setAttr('seatStart', 1);
    }
    if (group.getAttr('seatLabelReverse') == null) {
        group.setAttr('seatLabelReverse', false);
    }
    if (group.getAttr('seatDisplayedType') == null) {
        group.setAttr('seatDisplayedType', 'seat');
    }
}

export function getChairWidthPx(group) {
    return Number(group.getAttr('chairWidthFt') ?? DEFAULT_CHAIR_W_FT) * FOOT_TO_PX;
}

export function getChairDepthPx(group) {
    return Number(group.getAttr('chairDepthFt') ?? DEFAULT_CHAIR_D_FT) * FOOT_TO_PX;
}

/** Center-to-center distance along the row */
export function getSeatPitch(group) {
    const gap = Number(group.getAttr('seatSpacing') ?? 1) * FOOT_TO_PX * 0.1;
    const w = getChairWidthPx(group);
    return w + gap;
}

function orderedIndex(i, n, reverse) {
    return reverse ? n - 1 - i : i;
}

/**
 * Rebuilds seat units, row label, and seat labels from group attrs.
 */
export function rebuildRowVisuals(group) {
    applyDefaultRowAttrs(group);

    group.find('.seat-unit').forEach((u) => u.destroy());
    group.find('.row-axis-label').forEach((n) => n.destroy());

    const n = Math.max(1, Math.min(80, Math.round(Number(group.getAttr('seats')) || 1)));
    group.setAttr('seats', n);

    const pitch = getSeatPitch(group);
    const totalW = n * pitch - Number(group.getAttr('seatSpacing') ?? 1) * FOOT_TO_PX * 0.1;
    const half = totalW / 2;

    const shape = group.getAttr('seatShape') || 'circle';
    const fill = group.getAttr('seatFill') || SEAT_FILL;
    const stroke = group.getAttr('seatStroke') || SEAT_STROKE;
    const sw = Number(group.getAttr('seatStrokeWidth') ?? 1.5);
    const rotEach = Number(group.getAttr('seatRotationDeg') ?? 0);
    const curve = Number(group.getAttr('curve') ?? 0);

    const wPx = getChairWidthPx(group);
    const dPx = getChairDepthPx(group);

    const seatLabelOn = !!group.getAttr('seatLabelEnabled');
    const stype = normalizeLabelType(group.getAttr('seatLabelType'));
    const sStart = Math.floor(Number(group.getAttr('seatStart') ?? 0));
    const sRev = !!group.getAttr('seatLabelReverse');

    for (let i = 0; i < n; i++) {
        const cx = -half + wPx / 2 + i * pitch;
        const curveY = n > 1 ? Math.sin((i / (n - 1)) * Math.PI) * curve * 10 : 0;

        const unit = new Konva.Group({
            x: cx,
            y: curveY,
            rotation: rotEach,
            name: 'seat-unit',
        });

        let body;
        if (shape === 'square') {
            body = new Konva.Rect({
                x: -wPx / 2,
                y: -dPx / 2,
                width: wPx,
                height: dPx,
                fill,
                stroke,
                strokeWidth: sw,
                cornerRadius: 2,
                name: 'seat',
            });
        } else {
            body = new Konva.Circle({
                x: 0,
                y: 0,
                radius: wPx / 2,
                fill,
                stroke,
                strokeWidth: sw,
                name: 'seat',
            });
        }
        unit.add(body);

        if (seatLabelOn) {
            const ord = orderedIndex(i, n, sRev);
            const prefix =
                group.getAttr('seatDisplayedType') === 'row' ? 'R' : '';
            const txt = prefix + formatIndexedLabel(stype, sStart, ord);
            let bw;
            let bh;
            if (shape === 'square') {
                bw = wPx;
                bh = dPx;
            } else {
                const inset = 0.9;
                bw = wPx * inset;
                bh = wPx * inset;
            }
            const fs = Math.min(11, Math.max(6, Math.min(bw, bh) * 0.3));
            unit.add(
                new Konva.Text({
                    x: -bw / 2,
                    y: -bh / 2,
                    width: bw,
                    height: bh,
                    align: 'center',
                    verticalAlign: 'middle',
                    text: txt,
                    fontSize: fs,
                    fontStyle: '600',
                    fill: '#374151',
                    name: 'seat-label',
                    listening: false,
                }),
            );
        }

        group.add(unit);
    }

    if (group.getAttr('rowLabelEnabled')) {
        const rtype = normalizeLabelType(group.getAttr('rowLabelType'));
        const rStart = Math.floor(Number(group.getAttr('rowStart') ?? 0));
        const pos = Math.max(0, Math.min(8, Math.round(Number(group.getAttr('rowLabelPosition') ?? 4))));
        const t = pos / 8;
        const lx = -half + t * totalW;
        const ly = -Math.max(wPx, dPx) / 2 - 16;

        const disp = group.getAttr('rowDisplayedType') || 'row';
        const section = (group.getAttr('sectionLabel') || '').trim();
        let text;
        if (disp === 'section') {
            text = section || 'Section';
        } else {
            text = formatIndexedLabel(rtype, rStart, 0);
        }

        group.add(
            new Konva.Text({
                x: lx - 36,
                y: ly,
                width: 72,
                align: 'center',
                text,
                fontSize: 11,
                fontStyle: '600',
                fill: '#1f2937',
                name: 'row-axis-label',
                listening: false,
            }),
        );
    }

    attachSeatTooltips(group);
    store.mainLayer?.batchDraw();
}
