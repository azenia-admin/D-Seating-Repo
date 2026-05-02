import Konva from 'konva';
import { store } from './store.js';
import {
    FOOT_TO_PX,
    SEAT_FILL,
    SEAT_SPACING_PT,
    SEAT_STROKE,
    SHAPE_FILL,
    SHAPE_STROKE,
    TABLE_FILL,
    TABLE_STROKE,
} from './constants.js';
import { generateId } from './utils.js';
import { getRelativePointerPosition } from './pointer.js';
import { updateCursor } from './cursor.js';
import { attachSeatTooltips } from './seat-tooltips.js';
import { applyDefaultRowAttrs, rebuildRowVisuals } from './row-geometry.js';
import { formatIndexedLabel } from './seat-label-formats.js';
import { recordSnapshot } from './history.js';
import { clampGroupToRoom, getClampedLayerPositionForGroup } from './room-bounds.js';

/** When several objects are selected, dragging one moves all (see dragstart / dragmove). */
let multiDragState = null;

export { getRelativePointerPosition };

let selectHandler = () => {};

export function setSelectHandler(fn) {
    selectHandler = typeof fn === 'function' ? fn : () => {};
}

export function getSelectHandler() {
    return selectHandler;
}

export function rebindPlacedGroup(group) {
    wireGroupInteraction(group);
    if (store.readOnly) {
        group.draggable(false);
        if (group.getAttr('objectType') === 'text') {
            group.findOne('.text-node')?.off('dblclick');
        }
        return;
    }
    if (group.getAttr('objectType') === 'text') {
        const text = group.findOne('.text-node');
        if (text) {
            text.off('dblclick');
            text.on('dblclick', () => startInlineTextEdit(text, group));
        }
    }
}

export function placeRowAt(pos, tool, angleDeg = 0) {
    const seats = tool.seats || 3;

    const group = new Konva.Group({
        x: pos.x,
        y: pos.y,
        rotation: angleDeg,
        draggable: true,
        name: 'seating-row',
        id: generateId(),
    });

    group.setAttr('objectType', 'row');
    group.setAttr('seats', seats);
    group.setAttr('rowLabel', '');
    group.setAttr('curve', 0);
    group.setAttr('ticket_type', null);
    group.setAttr('seatSpacing', tool.seatSpacing ?? SEAT_SPACING_PT);

    applyDefaultRowAttrs(group);
    rebuildRowVisuals(group);

    wireGroupInteraction(group);
    return group;
}

function placeCircleTable(pos, tool) {
    const radiusPx = (tool.tableDiameter / 2) * FOOT_TO_PX;
    const group = new Konva.Group({
        x: pos.x,
        y: pos.y,
        draggable: true,
        name: 'table-circle',
        id: generateId(),
    });
    group.setAttr('objectType', 'table');
    group.setAttr('tableType', 'circle');
    group.setAttr('tableDiameter', tool.tableDiameter);
    group.setAttr('label', 'Table');
    group.setAttr('ticket_type', null);
    group.setAttr('chairs', 0);

    const chairsGroup = new Konva.Group({ name: 'table-chairs' });
    const circle = new Konva.Circle({
        x: 0,
        y: 0,
        radius: radiusPx,
        fill: TABLE_FILL,
        stroke: TABLE_STROKE,
        strokeWidth: 1.5,
        name: 'table-body',
    });
    const label = new Konva.Text({
        x: -radiusPx,
        y: -8,
        width: radiusPx * 2,
        align: 'center',
        text: group.getAttr('label'),
        fontSize: 11,
        fill: '#92400e',
        name: 'table-label',
    });
    group.add(chairsGroup, circle, label);
    wireGroupInteraction(group);
    return group;
}

function placeRectTable(pos, tool) {
    const w = tool.tableW * FOOT_TO_PX;
    const h = tool.tableH * FOOT_TO_PX;
    const group = new Konva.Group({
        x: pos.x - w / 2,
        y: pos.y - h / 2,
        draggable: true,
        name: 'table-rect',
        id: generateId(),
    });
    group.setAttr('objectType', 'table');
    group.setAttr('tableType', 'rect');
    group.setAttr('tableW', tool.tableW);
    group.setAttr('tableH', tool.tableH);
    group.setAttr('label', 'Table');
    group.setAttr('ticket_type', null);
    group.setAttr('chairs', 0);

    const chairsGroup = new Konva.Group({ name: 'table-chairs' });
    const rect = new Konva.Rect({
        x: 0,
        y: 0,
        width: w,
        height: h,
        fill: TABLE_FILL,
        stroke: TABLE_STROKE,
        strokeWidth: 1.5,
        cornerRadius: 3,
        name: 'table-body',
    });
    const label = new Konva.Text({
        x: 0,
        y: h / 2 - 7,
        width: w,
        align: 'center',
        text: group.getAttr('label'),
        fontSize: 11,
        fill: '#92400e',
        name: 'table-label',
    });
    group.add(chairsGroup, rect, label);
    wireGroupInteraction(group);
    return group;
}

const TABLE_ARC_PER_CHAIR_FT = 2.0;
const TABLE_D_MIN_FT = 3;
const TABLE_D_MAX_FT = 24;
/** Chair marker width (feet); visual scale similar to row seats */
const TABLE_SEAT_W_FT = 1.4;
const TABLE_CHAIR_GAP_PX = 2;

function ensureTableChairsGroup(group) {
    let cg = group.findOne('.table-chairs');
    if (!cg) {
        cg = new Konva.Group({ name: 'table-chairs' });
        group.add(cg);
        cg.moveToBottom();
    }
    return cg;
}

/**
 * Clockwise-from-top perimeter points for chair centers, offset `d` outside the table rect (0,0)-(w,h).
 */
function rectTableChairCenters(w, h, d, n) {
    if (n <= 0) {
        return [];
    }
    const L = 2 * (w + 2 * d) + 2 * (h + 2 * d);
    const segs = [
        { x0: w / 2, y0: -d, x1: w + d, y1: -d, len: w / 2 + d },
        { x0: w + d, y0: -d, x1: w + d, y1: h + d, len: h + 2 * d },
        { x0: w + d, y0: h + d, x1: -d, y1: h + d, len: w + 2 * d },
        { x0: -d, y0: h + d, x1: -d, y1: -d, len: h + 2 * d },
        { x0: -d, y0: -d, x1: w / 2, y1: -d, len: w / 2 + d },
    ];
    const out = [];
    for (let i = 0; i < n; i++) {
        let s = ((i + 0.5) / n) * L;
        for (const seg of segs) {
            if (s <= seg.len + 1e-9) {
                const t = seg.len > 0 ? s / seg.len : 0;
                out.push({
                    x: seg.x0 + t * (seg.x1 - seg.x0),
                    y: seg.y0 + t * (seg.y1 - seg.y0),
                });
                break;
            }
            s -= seg.len;
        }
    }
    return out;
}

function rebuildTableChairMarkers(group) {
    const cg = ensureTableChairsGroup(group);
    cg.destroyChildren();

    const n = Math.max(0, Math.min(99, Math.floor(Number(group.getAttr('chairs')) || 0)));
    if (n === 0) {
        attachSeatTooltips(group);
        return;
    }

    const wPx = TABLE_SEAT_W_FT * FOOT_TO_PX;
    const chairR = wPx / 2;
    const fill = SEAT_FILL;
    const stroke = SEAT_STROKE;
    const sw = 1.5;
    const seatStart = Math.max(1, Math.min(9999, Math.trunc(Number(group.getAttr('seatLabelStart')) || 1)));
    const ccwLabels = group.getAttr('seatLabelDirection') === 'counterclockwise';

    const t = group.getAttr('tableType');
    let centers;
    if (t === 'circle') {
        const body = group.findOne('.table-body');
        const r = typeof body?.radius === 'function' ? body.radius() : 0;
        const R = r + chairR + TABLE_CHAIR_GAP_PX;
        centers = [];
        for (let i = 0; i < n; i++) {
            const angle = -Math.PI / 2 + (i * 2 * Math.PI) / n;
            centers.push({ x: R * Math.cos(angle), y: R * Math.sin(angle) });
        }
    } else {
        const wFt = Number(group.getAttr('tableW'));
        const hFt = Number(group.getAttr('tableH'));
        const w = (Number.isFinite(wFt) && wFt > 0 ? wFt : 4) * FOOT_TO_PX;
        const h = (Number.isFinite(hFt) && hFt > 0 ? hFt : 4) * FOOT_TO_PX;
        const d = chairR + TABLE_CHAIR_GAP_PX;
        centers = rectTableChairCenters(w, h, d, n);
    }

    for (let i = 0; i < n; i++) {
        const { x, y } = centers[i];
        const ord = ccwLabels && n > 0 ? (n - i) % n : i;
        const labelText = formatIndexedLabel('numeric', seatStart, ord);

        const unit = new Konva.Group({
            x,
            y,
            name: 'seat-unit',
        });
        unit.add(
            new Konva.Circle({
                x: 0,
                y: 0,
                radius: chairR,
                fill,
                stroke,
                strokeWidth: sw,
                name: 'seat',
            }),
        );
        unit.add(
            new Konva.Text({
                x: -18,
                y: chairR + 2,
                width: 36,
                align: 'center',
                text: labelText,
                fontSize: 8,
                fill: '#374151',
                name: 'seat-label',
                listening: false,
            }),
        );
        cg.add(unit);
    }

    attachSeatTooltips(group);
}

export function applyDefaultTableAttrs(group) {
    if (group.getAttr('objectType') !== 'table') {
        return;
    }
    if (group.getAttr('chairs') == null) {
        group.setAttr('chairs', 0);
    }
    if (group.getAttr('tableSectionLabel') == null) {
        group.setAttr('tableSectionLabel', '');
    }
    if (group.getAttr('tableLabelVisible') == null) {
        group.setAttr('tableLabelVisible', true);
    }
    if (group.getAttr('tableAutoRadius') == null) {
        group.setAttr('tableAutoRadius', false);
    }
    if (group.getAttr('seatLabelStart') == null) {
        group.setAttr('seatLabelStart', 1);
    }
    if (group.getAttr('seatLabelDirection') == null) {
        group.setAttr('seatLabelDirection', 'clockwise');
    }
}

/**
 * Updates table body geometry (circle radius / label layout) from attrs.
 */
export function rebuildTableVisuals(group) {
    if (group.getAttr('objectType') !== 'table') {
        return;
    }
    applyDefaultTableAttrs(group);
    const lbl = group.findOne('.table-label');
    const visible = group.getAttr('tableLabelVisible') !== false;
    if (lbl) {
        lbl.visible(visible);
    }

    const t = group.getAttr('tableType');
    if (t === 'circle') {
        let d = Number(group.getAttr('tableDiameter'));
        if (!Number.isFinite(d) || d < TABLE_D_MIN_FT) {
            d = 4;
        }
        if (group.getAttr('tableAutoRadius')) {
            const n = Math.max(0, Math.floor(Number(group.getAttr('chairs')) || 0));
            if (n > 0) {
                d = Math.max(
                    TABLE_D_MIN_FT,
                    Math.min(TABLE_D_MAX_FT, (n * TABLE_ARC_PER_CHAIR_FT) / Math.PI),
                );
                group.setAttr('tableDiameter', d);
            }
        }
        const r = (d / 2) * FOOT_TO_PX;
        const body = group.findOne('.table-body');
        if (body && typeof body.radius === 'function') {
            body.radius(r);
        }
        if (lbl) {
            lbl.width(r * 2);
            lbl.x(-r);
        }
    } else if (t === 'rect') {
        const wFt = Number(group.getAttr('tableW'));
        const hFt = Number(group.getAttr('tableH'));
        const w = (Number.isFinite(wFt) && wFt > 0 ? wFt : 4) * FOOT_TO_PX;
        const h = (Number.isFinite(hFt) && hFt > 0 ? hFt : 4) * FOOT_TO_PX;
        if (lbl) {
            lbl.width(w);
            lbl.y(h / 2 - 7);
        }
    }

    rebuildTableChairMarkers(group);
    store.mainLayer?.batchDraw();
}

export const SHAPE_SIZE_MIN_FT = 0.5;
export const SHAPE_SIZE_MAX_FT = 200;

export function clampShapeDimFt(n) {
    const x = Number(n);
    if (!Number.isFinite(x)) {
        return 5;
    }
    return Math.max(SHAPE_SIZE_MIN_FT, Math.min(SHAPE_SIZE_MAX_FT, x));
}

/**
 * @param {unknown} s
 * @param {string} fallback
 */
export function normalizeShapeHex(s, fallback) {
    const t = String(s ?? '').trim();
    if (/^#[0-9A-Fa-f]{6}$/.test(t)) {
        return t.toLowerCase();
    }
    if (/^#[0-9A-Fa-f]{3}$/.test(t)) {
        const r = t[1];
        const g = t[2];
        const b = t[3];
        return `#${r}${r}${g}${g}${b}${b}`.toLowerCase();
    }
    return fallback;
}

/**
 * @param {import('konva').Group} group
 */
export function resolveShapeKonvaFill(group) {
    if (group.getAttr('shapeFillTransparent')) {
        return 'rgba(0,0,0,0)';
    }
    return normalizeShapeHex(group.getAttr('shapeFill'), SHAPE_FILL);
}

/**
 * @param {import('konva').Group} group
 */
export function resolveShapeKonvaStroke(group) {
    return normalizeShapeHex(group.getAttr('shapeStroke'), SHAPE_STROKE);
}

export function applyDefaultShapeAttrs(group) {
    if (group.getAttr('objectType') !== 'shape') {
        return;
    }
    if (group.getAttr('shapeWidthFt') == null) {
        group.setAttr('shapeWidthFt', 5);
    }
    if (group.getAttr('shapeHeightFt') == null) {
        group.setAttr('shapeHeightFt', 5);
    }
    if (group.getAttr('shapeFill') == null) {
        group.setAttr('shapeFill', SHAPE_FILL);
    }
    if (group.getAttr('shapeStroke') == null) {
        group.setAttr('shapeStroke', SHAPE_STROKE);
    }
    if (group.getAttr('shapeFillTransparent') == null) {
        group.setAttr('shapeFillTransparent', false);
    }
}

/**
 * Rebuilds the `.shape-body` node from shapeType + shapeWidthFt / shapeHeightFt (feet).
 */
export function rebuildShapeVisuals(group) {
    if (group.getAttr('objectType') !== 'shape') {
        return;
    }
    applyDefaultShapeAttrs(group);
    let wFt = clampShapeDimFt(group.getAttr('shapeWidthFt'));
    let hFt = clampShapeDimFt(group.getAttr('shapeHeightFt'));
    const st = group.getAttr('shapeType');
    if (st === 'circle' || st === 'triangle') {
        const s = Math.max(wFt, hFt);
        wFt = hFt = s;
        group.setAttr('shapeWidthFt', wFt);
        group.setAttr('shapeHeightFt', hFt);
    }
    const wPx = wFt * FOOT_TO_PX;
    const hPx = hFt * FOOT_TO_PX;
    const fill = resolveShapeKonvaFill(group);
    const stroke = resolveShapeKonvaStroke(group);

    group.getChildren().forEach((ch) => ch.destroy());

    let body;
    switch (st) {
        case 'circle': {
            const r = Math.max(wPx, hPx) / 2;
            body = new Konva.Circle({
                x: 0,
                y: 0,
                radius: r,
                fill,
                stroke,
                strokeWidth: 1.5,
                name: 'shape-body',
            });
            break;
        }
        case 'square':
            body = new Konva.Rect({
                x: -wPx / 2,
                y: -hPx / 2,
                width: wPx,
                height: hPx,
                fill,
                stroke,
                strokeWidth: 1.5,
                cornerRadius: 2,
                name: 'shape-body',
            });
            break;
        case 'triangle': {
            const r = Math.max(wPx, hPx) / 2;
            body = new Konva.RegularPolygon({
                x: 0,
                y: 0,
                sides: 3,
                radius: r,
                fill,
                stroke,
                strokeWidth: 1.5,
                name: 'shape-body',
            });
            break;
        }
        default: {
            group.setAttr('shapeType', 'square');
            body = new Konva.Rect({
                x: -wPx / 2,
                y: -hPx / 2,
                width: wPx,
                height: hPx,
                fill,
                stroke,
                strokeWidth: 1.5,
                cornerRadius: 2,
                name: 'shape-body',
            });
            break;
        }
    }
    group.add(body);
    store.mainLayer?.batchDraw();
}

/**
 * @param {{ x: number, y: number }} center — mainLayer coordinates
 * @param {{ type: string, subtype: string }} tool
 * @param {number} widthFt
 * @param {number} heightFt
 */
export function createShapeGroup(center, tool, widthFt, heightFt) {
    const group = new Konva.Group({
        x: center.x,
        y: center.y,
        draggable: true,
        name: 'shape',
        id: generateId(),
    });
    group.setAttr('objectType', 'shape');
    group.setAttr('shapeType', tool.subtype);
    group.setAttr('shapeWidthFt', clampShapeDimFt(widthFt));
    group.setAttr('shapeHeightFt', clampShapeDimFt(heightFt));
    rebuildShapeVisuals(group);
    wireGroupInteraction(group);
    return group;
}

function placeShape(pos, tool) {
    return createShapeGroup(pos, tool, 5, 5);
}

function placeText(pos) {
    const group = new Konva.Group({
        x: pos.x,
        y: pos.y,
        draggable: true,
        name: 'text-label',
        id: generateId(),
    });
    group.setAttr('objectType', 'text');

    const text = new Konva.Text({
        x: 0,
        y: 0,
        text: 'Label',
        fontSize: 14,
        fill: '#374151',
        name: 'text-node',
    });
    text.on('dblclick', () => startInlineTextEdit(text, group));
    group.add(text);
    wireGroupInteraction(group);
    return group;
}

function placeTag(pos) {
    const group = new Konva.Group({
        x: pos.x,
        y: pos.y,
        draggable: true,
        name: 'tag-label',
        id: generateId(),
    });
    group.setAttr('objectType', 'tag');

    const text = new Konva.Text({
        x: 0,
        y: 0,
        text: 'Tag',
        fontSize: 13,
        fontStyle: 'bold',
        fill: '#1d4ed8',
        name: 'tag-node',
    });
    group.add(text);
    wireGroupInteraction(group);
    return group;
}

function startInlineTextEdit(textNode, group) {
    const stage = store.stage;
    if (!stage) {
        return;
    }
    const abs = textNode.getAbsolutePosition();
    const area = stage.container().getBoundingClientRect();
    const input = document.createElement('input');
    input.type = 'text';
    input.value = textNode.text();
    input.className = 'sp-inline-text-edit';
    input.style.position = 'fixed';
    input.style.left = `${area.left + abs.x}px`;
    input.style.top = `${area.top + abs.y}px`;
    input.style.fontSize = `${textNode.fontSize()}px`;
    input.style.zIndex = '2000';
    document.body.appendChild(input);
    input.focus();
    input.select();

    const done = () => {
        const v = input.value.trim() || 'Label';
        textNode.text(v);
        input.remove();
        store.mainLayer?.batchDraw();
        recordSnapshot();
    };

    input.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            done();
        }
        if (e.key === 'Escape') {
            input.remove();
        }
    });
    input.addEventListener('blur', done);
}

function wireGroupInteraction(group) {
    group.off('click tap');
    group.off('dragend');
    group.off('dragstart');
    group.off('dragmove');
    group.off('mouseenter');
    group.off('mouseleave');

    group.dragBoundFunc((pos) => {
        const nodes = store.selectedNodes;
        if (nodes.length > 1 && nodes.includes(group)) {
            return pos;
        }
        return getClampedLayerPositionForGroup(group, pos);
    });

    group.on('dragstart', () => {
        const nodes = store.selectedNodes;
        if (nodes.length > 1 && nodes.includes(group)) {
            multiDragState = {
                leaderId: group.id(),
                startX: group.x(),
                startY: group.y(),
                peers: nodes.map((g) => ({ g, ox: g.x(), oy: g.y() })),
            };
        } else {
            multiDragState = null;
        }
    });

    group.on('dragmove', () => {
        if (!multiDragState || multiDragState.leaderId !== group.id()) {
            return;
        }
        const dx = group.x() - multiDragState.startX;
        const dy = group.y() - multiDragState.startY;
        multiDragState.peers.forEach(({ g, ox, oy }) => {
            if (g === group) {
                return;
            }
            g.position({ x: ox + dx, y: oy + dy });
        });
        store.mainLayer?.batchDraw();
    });

    group.on('dragend', () => {
        multiDragState = null;
        store.mainLayer?.batchDraw();
        recordSnapshot();
    });
    group.on('click tap', (e) => {
        if (store.suppressPlacementClick) {
            return;
        }
        e.cancelBubble = true;
        selectHandler(group);
    });
    group.on('mouseenter', () => {
        if (store.stage?.container()) {
            store.stage.container().style.cursor = 'move';
        }
    });
    group.on('mouseleave', () => {
        updateCursor();
    });

    attachSeatTooltips(group);
}

export function placeObject(pos) {
    if (store.readOnly) {
        return;
    }
    const tool = store.activeTool;
    if (!tool?.type) {
        return;
    }

    let group;
    switch (tool.type) {
        case 'row':
            group = placeRowAt(pos, tool, 0);
            break;
        case 'table': {
            const st = tool.subtype || '';
            const isCircle = st.startsWith('circle') || tool.tableType === 'circle';
            group = isCircle ? placeCircleTable(pos, tool) : placeRectTable(pos, tool);
            break;
        }
        case 'shape':
            group = placeShape(pos, tool);
            break;
        case 'chair':
            group = placeRowAt(pos, { ...tool, seats: 1 }, 0);
            break;
        case 'text':
            group = placeText(pos);
            break;
        case 'tag':
            group = placeTag(pos);
            break;
        default:
            return;
    }

    if (group) {
        store.mainLayer.add(group);
        group.moveToTop();
        store.objects.push(group);
        clampGroupToRoom(group);
        store.mainLayer.batchDraw();
        selectHandler(group);
        recordSnapshot();
    }
}
