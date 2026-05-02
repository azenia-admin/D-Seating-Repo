import Konva from 'konva';
import { store } from './store.js';
import { generateId } from './utils.js';
import {
    applyDefaultTableAttrs,
    rebindPlacedGroup,
    rebuildTableVisuals,
    applyDefaultShapeAttrs,
    rebuildShapeVisuals,
    clampShapeDimFt,
    SHAPE_SIZE_MIN_FT,
} from './placement.js';
import { FOOT_TO_PX } from './constants.js';
import { applyDefaultRowAttrs, rebuildRowVisuals, getSeatPitch, ROW_REBUILD_KEYS } from './row-geometry.js';
import {
    clearRightPanel,
    renderMultiSelectPanel,
    renderRightPanel,
    renderRowGroupPanel,
} from './right-panel.js';
import { updateCursor } from './cursor.js';
import { recordSnapshot, recordSnapshotDebounced } from './history.js';
import {
    clampGroupToRoom,
    getPlacedObjectBBoxInLayer,
    getPlacedObjectBBoxInStage,
    getRowLocalUnionExtents,
    getUnionBBoxLayer,
} from './room-bounds.js';

const HANDLE_NAME = 'selection-handle';

const SHAPE_REBUILD_KEYS = new Set(['shapeWidthFt', 'shapeHeightFt']);
const SHAPE_STYLE_KEYS = new Set(['shapeFill', 'shapeStroke', 'shapeFillTransparent']);

const TABLE_REBUILD_KEYS = new Set([
    'chairs',
    'tableDiameter',
    'tableAutoRadius',
    'tableLabelVisible',
    'tableW',
    'tableH',
    'seatLabelStart',
    'seatLabelDirection',
]);

let selectionLayer;
const activeHandles = [];

function isFloorTarget(target) {
    if (!target || target === store.stage) {
        return true;
    }
    const n = typeof target.name === 'function' ? target.name() : '';
    return n === 'room-bg' || n === 'grid-dot';
}

function getGroupBBox(group) {
    const b = getPlacedObjectBBoxInLayer(group);
    if (b && Number.isFinite(b.width) && b.width >= 0) {
        return b;
    }
    return group.getClientRect({ skipStroke: false, relativeTo: store.mainLayer });
}

function toStage(lx, ly) {
    const layer = store.mainLayer;
    const scale = layer.scaleX();
    const pos = layer.position();
    return { x: lx * scale + pos.x, y: ly * scale + pos.y };
}

function clearHandles() {
    activeHandles.forEach((h) => h.destroy());
    activeHandles.length = 0;
}

function pushHandle(node) {
    selectionLayer.add(node);
    activeHandles.push(node);
}

export function refreshSelectionHandles() {
    if (store.selectedNodes.length > 1) {
        selectObjects(store.selectedNodes);
    } else if (store.selectedNode) {
        selectObject(store.selectedNode);
    }
}

function getGroupCenterStage(group) {
    const bbox = getGroupBBox(group);
    const cx = bbox.x + bbox.width / 2;
    const cy = bbox.y + bbox.height / 2;
    return toStage(cx, cy);
}

function addRotationDrag(rotHandle, group) {
    let startAngle = 0;
    let startRotation = 0;

    rotHandle.on('mousedown touchstart', (e) => {
        e.cancelBubble = true;
        const center = getGroupCenterStage(group);
        const pos = store.stage.getPointerPosition();
        startAngle = Math.atan2(pos.y - center.y, pos.x - center.x);
        startRotation = group.rotation();

        const onMove = () => {
            const p = store.stage.getPointerPosition();
            if (!p) {
                return;
            }
            const angle = Math.atan2(p.y - center.y, p.x - center.x);
            const delta = ((angle - startAngle) * 180) / Math.PI;
            group.rotation(startRotation + delta);
            store.mainLayer?.batchDraw();
            selectObject(group);
        };

        const onUp = () => {
            window.removeEventListener('mousemove', onMove);
            window.removeEventListener('mouseup', onUp);
            window.removeEventListener('touchmove', onMove);
            window.removeEventListener('touchend', onUp);
            clampGroupToRoom(group);
            recordSnapshot();
        };

        window.addEventListener('mousemove', onMove);
        window.addEventListener('mouseup', onUp);
        window.addEventListener('touchmove', onMove, { passive: false });
        window.addEventListener('touchend', onUp);
    });
}

function addMultiRotationDrag(rotHandle, groups) {
    let startAngle = 0;
    /** @type {number[]} */
    let startRotations = [];

    rotHandle.on('mousedown touchstart', (e) => {
        e.cancelBubble = true;
        const u = getUnionBBoxLayer(groups);
        if (!u || !store.mainLayer || !store.stage) {
            return;
        }
        const midX = u.x + u.width / 2;
        const midY = u.y + u.height / 2;
        const centerStage = toStage(midX, midY); // union bbox center (layer → stage)
        const pos = store.stage.getPointerPosition();
        if (!pos) {
            return;
        }
        startAngle = Math.atan2(pos.y - centerStage.y, pos.x - centerStage.x);
        startRotations = groups.map((g) => g.rotation());

        const onMove = () => {
            const p = store.stage.getPointerPosition();
            if (!p) {
                return;
            }
            const angle = Math.atan2(p.y - centerStage.y, p.x - centerStage.x);
            const delta = ((angle - startAngle) * 180) / Math.PI;
            groups.forEach((g, i) => {
                g.rotation(startRotations[i] + delta);
            });
            store.mainLayer?.batchDraw();
            selectionLayer?.batchDraw();
        };

        const onUp = () => {
            window.removeEventListener('mousemove', onMove);
            window.removeEventListener('mouseup', onUp);
            window.removeEventListener('touchmove', onMove);
            window.removeEventListener('touchend', onUp);
            groups.forEach((g) => clampGroupToRoom(g));
            recordSnapshot();
            refreshSelectionHandles();
        };

        window.addEventListener('mousemove', onMove);
        window.addEventListener('mouseup', onUp);
        window.addEventListener('touchmove', onMove, { passive: false });
        window.addEventListener('touchend', onUp);
    });
}

function drawMultiSelectionChrome(groups) {
    groups.forEach((g) => appendObjectSelectionOutline(g));
    const u = getUnionBBoxLayer(groups);
    if (!u || !store.mainLayer) {
        return;
    }
    const midX = u.x + u.width / 2;
    const rotCenter = toStage(midX, u.y - 20 / store.mainLayer.scaleY());
    const rotHandle = new Konva.Circle({
        x: rotCenter.x,
        y: rotCenter.y,
        radius: 10,
        fill: '#22c55e',
        stroke: '#16a34a',
        strokeWidth: 1,
        name: HANDLE_NAME,
    });
    pushHandle(rotHandle);
    pushHandle(
        new Konva.Text({
            x: rotCenter.x - 7,
            y: rotCenter.y - 7,
            text: '↻',
            fontSize: 13,
            fill: '#fff',
            listening: false,
            name: HANDLE_NAME,
        }),
    );
    pushHandle(
        new Konva.Circle({
            x: rotCenter.x,
            y: rotCenter.y + 16,
            radius: 4,
            fill: '#3b82f6',
            listening: false,
            name: HANDLE_NAME,
        }),
    );
    addMultiRotationDrag(rotHandle, groups);
}

/** Blue dashed outline in stage space (shared by single-row handles and multi-select). */
function appendObjectSelectionOutline(group) {
    const bbox = getGroupBBox(group);
    const type = group.getAttr('objectType');
    if (type === 'row') {
        const ext = getRowLocalUnionExtents(group);
        const padL = 3;
        if (ext && store.mainLayer) {
            const tr = group.getAbsoluteTransform();
            const pt = (lx, ly) => {
                const p = tr.point({ x: lx, y: ly });
                return [p.x, p.y];
            };
            const c1 = pt(ext.minX - padL, ext.minY - padL);
            const c2 = pt(ext.maxX + padL, ext.minY - padL);
            const c3 = pt(ext.maxX + padL, ext.maxY + padL);
            const c4 = pt(ext.minX - padL, ext.maxY + padL);
            pushHandle(
                new Konva.Line({
                    points: [...c1, ...c2, ...c3, ...c4],
                    closed: true,
                    stroke: '#3b82f6',
                    strokeWidth: 1.5,
                    dash: [4, 3],
                    listening: false,
                    name: HANDLE_NAME,
                }),
            );
            return;
        }
    }
    const tl = toStage(bbox.x, bbox.y);
    const w = bbox.width * store.mainLayer.scaleX();
    const h = bbox.height * store.mainLayer.scaleY();
    pushHandle(
        new Konva.Rect({
            x: tl.x - 4,
            y: tl.y - 4,
            width: w + 8,
            height: h + 8,
            fill: 'transparent',
            stroke: '#3b82f6',
            strokeWidth: 1.5,
            dash: [4, 3],
            listening: false,
            name: HANDLE_NAME,
        }),
    );
}

function drawRowHandles(group) {
    const bbox = getGroupBBox(group);
    appendObjectSelectionOutline(group);

    const midX = bbox.x + bbox.width / 2;
    const rotCenter = toStage(midX, bbox.y - 20 / store.mainLayer.scaleY());
    const rotHandle = new Konva.Circle({
        x: rotCenter.x,
        y: rotCenter.y,
        radius: 10,
        fill: '#22c55e',
        stroke: '#16a34a',
        strokeWidth: 1,
        name: HANDLE_NAME,
    });
    pushHandle(rotHandle);
    pushHandle(
        new Konva.Text({
            x: rotCenter.x - 7,
            y: rotCenter.y - 7,
            text: '↻',
            fontSize: 13,
            fill: '#fff',
            listening: false,
            name: HANDLE_NAME,
        }),
    );
    pushHandle(
        new Konva.Circle({
            x: rotCenter.x,
            y: rotCenter.y + 16,
            radius: 4,
            fill: '#3b82f6',
            listening: false,
            name: HANDLE_NAME,
        }),
    );

    const left = toStage(bbox.x, bbox.y + bbox.height / 2);
    const right = toStage(bbox.x + bbox.width, bbox.y + bbox.height / 2);
    const leftH = makeSquareHandle(left.x, left.y, 'ew-resize');
    const rightH = makeSquareHandle(right.x, right.y, 'ew-resize');
    pushHandle(leftH);
    pushHandle(rightH);

    addRotationDrag(rotHandle, group);
    addRowResizeHandles(leftH, rightH, group);
}

function makeSquareHandle(x, y, cursor) {
    return new Konva.Rect({
        x: x - 6,
        y: y - 6,
        width: 12,
        height: 12,
        fill: '#fbbf24',
        stroke: '#d97706',
        strokeWidth: 1,
        cornerRadius: 2,
        name: HANDLE_NAME,
        ...(cursor ? { cursor } : {}),
    });
}

function addRowResizeHandles(leftH, rightH, group) {
    const seatPitch = () => getSeatPitch(group);

    const rebuildRowSeats = (newSeats) => {
        const n = Math.max(1, Math.min(80, Math.round(newSeats)));
        group.setAttr('seats', n);
        rebuildRowVisuals(group);
        selectObject(group);
    };

    let startSeats = group.getAttr('seats') || 1;

    rightH.on('mousedown touchstart', (e) => {
        e.cancelBubble = true;
        startSeats = group.getAttr('seats') || 1;
        const startX = store.stage.getPointerPosition()?.x ?? 0;

        const onMove = () => {
            const p = store.stage.getPointerPosition();
            if (!p) {
                return;
            }
            const dxStage = p.x - startX;
            const dxLayer = dxStage / store.mainLayer.scaleX();
            const deltaSeats = Math.round(dxLayer / seatPitch());
            rebuildRowSeats(startSeats + deltaSeats);
        };

        const onUp = () => {
            window.removeEventListener('mousemove', onMove);
            window.removeEventListener('mouseup', onUp);
            clampGroupToRoom(group);
            recordSnapshot();
        };
        window.addEventListener('mousemove', onMove);
        window.addEventListener('mouseup', onUp);
    });

    leftH.on('mousedown touchstart', (e) => {
        e.cancelBubble = true;
        startSeats = group.getAttr('seats') || 1;
        const startX = store.stage.getPointerPosition()?.x ?? 0;

        const onMove = () => {
            const p = store.stage.getPointerPosition();
            if (!p) {
                return;
            }
            const dxStage = p.x - startX;
            const dxLayer = dxStage / store.mainLayer.scaleX();
            const deltaSeats = Math.round(-dxLayer / seatPitch());
            rebuildRowSeats(startSeats + deltaSeats);
        };

        const onUp = () => {
            window.removeEventListener('mousemove', onMove);
            window.removeEventListener('mouseup', onUp);
            clampGroupToRoom(group);
            recordSnapshot();
        };
        window.addEventListener('mousemove', onMove);
        window.addEventListener('mouseup', onUp);
    });
}

function drawTableHandles(group) {
    const bbox = getGroupBBox(group);
    const topCenter = toStage(bbox.x + bbox.width / 2, bbox.y - 18 / store.mainLayer.scaleY());
    const topRight = toStage(bbox.x + bbox.width + 10 / store.mainLayer.scaleX(), bbox.y - 10 / store.mainLayer.scaleY());

    const rotHandle = new Konva.Circle({
        x: topCenter.x,
        y: topCenter.y,
        radius: 10,
        fill: '#22c55e',
        stroke: '#16a34a',
        strokeWidth: 1,
        name: HANDLE_NAME,
    });
    pushHandle(rotHandle);
    pushHandle(
        new Konva.Text({
            x: topCenter.x - 7,
            y: topCenter.y - 7,
            text: '↻',
            fontSize: 13,
            fill: '#fff',
            listening: false,
            name: HANDLE_NAME,
        }),
    );
    pushHandle(
        new Konva.Circle({
            x: topCenter.x,
            y: topCenter.y + 16,
            radius: 4,
            fill: '#3b82f6',
            listening: false,
            name: HANDLE_NAME,
        }),
    );

    const delHandle = new Konva.Circle({
        x: topRight.x,
        y: topRight.y,
        radius: 10,
        fill: '#ef4444',
        stroke: '#dc2626',
        strokeWidth: 1,
        name: HANDLE_NAME,
    });
    pushHandle(delHandle);
    pushHandle(
        new Konva.Text({
            x: topRight.x - 6,
            y: topRight.y - 7,
            text: '✕',
            fontSize: 12,
            fill: '#fff',
            listening: false,
            name: HANDLE_NAME,
        }),
    );

    delHandle.on('click tap', (e) => {
        e.cancelBubble = true;
        deleteSelectedObject();
    });

    addRotationDrag(rotHandle, group);
}

function layerPosFromStagePointer() {
    const p = store.stage?.getPointerPosition();
    if (!p || !store.mainLayer) {
        return null;
    }
    const layer = store.mainLayer;
    const sc = layer.scaleX() || 1;
    const pos = layer.position();
    return { x: (p.x - pos.x) / sc, y: (p.y - pos.y) / sc };
}

/** Layer coords of the corner opposite to (sx,sy) dragged corner; wPx/hPx full width/height in px */
function oppositeCornerLayer(group, sx, sy, wPx, hPx) {
    const rad = (group.rotation() * Math.PI) / 180;
    const c = Math.cos(rad);
    const sn = Math.sin(rad);
    const lx = (-sx * wPx) / 2;
    const ly = (-sy * hPx) / 2;
    const rx = lx * c - ly * sn;
    const ry = lx * sn + ly * c;
    return { x: group.x() + rx, y: group.y() + ry };
}

function invRotateVec(vx, vy, rotDeg) {
    const rad = (-rotDeg * Math.PI) / 180;
    const c = Math.cos(rad);
    const s = Math.sin(rad);
    return { x: vx * c - vy * s, y: vx * s + vy * c };
}

function centerFromOppositeCorner(fixX, fixY, sx, sy, wPx, hPx, rotDeg) {
    const rad = (rotDeg * Math.PI) / 180;
    const c = Math.cos(rad);
    const sn = Math.sin(rad);
    const lx = (-sx * wPx) / 2;
    const ly = (-sy * hPx) / 2;
    const rx = lx * c - ly * sn;
    const ry = lx * sn + ly * c;
    return { x: fixX - rx, y: fixY - ry };
}

function getShapeHalfExtentsPx(group) {
    const wFt = clampShapeDimFt(group.getAttr('shapeWidthFt'));
    const hFt = clampShapeDimFt(group.getAttr('shapeHeightFt'));
    return { wPx: wFt * FOOT_TO_PX, hPx: hFt * FOOT_TO_PX };
}

function localResizeCornerToStage(group, sx, sy) {
    const { wPx, hPx } = getShapeHalfExtentsPx(group);
    const st = group.getAttr('shapeType');
    let hw = wPx / 2;
    let hh = hPx / 2;
    if (st === 'circle' || st === 'triangle') {
        const r = Math.max(wPx, hPx) / 2;
        hw = hh = r;
    }
    const lx = sx * hw;
    const ly = sy * hh;
    const rad = (group.rotation() * Math.PI) / 180;
    const c = Math.cos(rad);
    const s = Math.sin(rad);
    const wx = lx * c - ly * s;
    const wy = lx * s + ly * c;
    return toStage(group.x() + wx, group.y() + wy);
}

function addShapeResizeDrag(handle, group, sx, sy) {
    handle.on('mousedown touchstart', (e) => {
        e.cancelBubble = true;
        const { wPx: w0Px, hPx: h0Px } = getShapeHalfExtentsPx(group);
        const fix = oppositeCornerLayer(group, sx, sy, w0Px, h0Px);
        const rot0 = group.rotation();
        const shapeType = group.getAttr('shapeType');
        const minPx = SHAPE_SIZE_MIN_FT * FOOT_TO_PX;

        const onMove = () => {
            const lp = layerPosFromStagePointer();
            if (!lp) {
                return;
            }
            const vx = lp.x - fix.x;
            const vy = lp.y - fix.y;
            const br = invRotateVec(vx, vy, rot0);
            let w1Px = Math.max(minPx, Math.abs(br.x));
            let h1Px = Math.max(minPx, Math.abs(br.y));
            if (shapeType === 'circle' || shapeType === 'triangle') {
                const m = Math.max(w1Px, h1Px);
                w1Px = h1Px = m;
            }
            const ctr = centerFromOppositeCorner(fix.x, fix.y, sx, sy, w1Px, h1Px, rot0);
            group.position(ctr);
            group.rotation(rot0);
            group.setAttr('shapeWidthFt', clampShapeDimFt(w1Px / FOOT_TO_PX));
            group.setAttr('shapeHeightFt', clampShapeDimFt(h1Px / FOOT_TO_PX));
            rebuildShapeVisuals(group);
            store.mainLayer?.batchDraw();
        };

        const onUp = () => {
            window.removeEventListener('mousemove', onMove);
            window.removeEventListener('mouseup', onUp);
            window.removeEventListener('touchmove', onMove);
            window.removeEventListener('touchend', onUp);
            clampGroupToRoom(group);
            refreshSelectionHandles();
            recordSnapshot();
        };

        window.addEventListener('mousemove', onMove);
        window.addEventListener('mouseup', onUp);
        window.addEventListener('touchmove', onMove, { passive: false });
        window.addEventListener('touchend', onUp);
    });
}

function drawShapeWithResizeHandles(group) {
    const bbox = getGroupBBox(group);
    const tl = toStage(bbox.x, bbox.y);
    const w = bbox.width * store.mainLayer.scaleX();
    const h = bbox.height * store.mainLayer.scaleY();

    pushHandle(
        new Konva.Rect({
            x: tl.x - 4,
            y: tl.y - 4,
            width: w + 8,
            height: h + 8,
            fill: 'transparent',
            stroke: '#3b82f6',
            strokeWidth: 1.5,
            dash: [4, 3],
            listening: false,
            name: HANDLE_NAME,
        }),
    );

    const corners = [
        { sx: -1, sy: -1 },
        { sx: 1, sy: -1 },
        { sx: 1, sy: 1 },
        { sx: -1, sy: 1 },
    ];
    for (const { sx, sy } of corners) {
        const p = localResizeCornerToStage(group, sx, sy);
        const hnd = new Konva.Circle({
            x: p.x,
            y: p.y,
            radius: 7,
            fill: '#ffffff',
            stroke: '#2563eb',
            strokeWidth: 2,
            name: HANDLE_NAME,
        });
        hnd.setAttr('hitStrokeWidth', 14);
        pushHandle(hnd);
        addShapeResizeDrag(hnd, group, sx, sy);
    }

    const rotCenter = toStage(bbox.x + bbox.width / 2, bbox.y - 20 / store.mainLayer.scaleY());
    const rotHandle = new Konva.Circle({
        x: rotCenter.x,
        y: rotCenter.y,
        radius: 10,
        fill: '#22c55e',
        stroke: '#16a34a',
        strokeWidth: 1,
        name: HANDLE_NAME,
    });
    pushHandle(rotHandle);
    pushHandle(
        new Konva.Text({
            x: rotCenter.x - 7,
            y: rotCenter.y - 7,
            text: '↻',
            fontSize: 13,
            fill: '#fff',
            listening: false,
            name: HANDLE_NAME,
        }),
    );
    addRotationDrag(rotHandle, group);
}

function drawShapeHandles(group) {
    const bbox = getGroupBBox(group);
    const tl = toStage(bbox.x, bbox.y);
    const w = bbox.width * store.mainLayer.scaleX();
    const h = bbox.height * store.mainLayer.scaleY();

    pushHandle(
        new Konva.Rect({
            x: tl.x - 4,
            y: tl.y - 4,
            width: w + 8,
            height: h + 8,
            fill: 'transparent',
            stroke: '#3b82f6',
            strokeWidth: 1.5,
            dash: [4, 3],
            listening: false,
            name: HANDLE_NAME,
        }),
    );

    const rotCenter = toStage(bbox.x + bbox.width / 2, bbox.y - 20 / store.mainLayer.scaleY());
    const rotHandle = new Konva.Circle({
        x: rotCenter.x,
        y: rotCenter.y,
        radius: 10,
        fill: '#22c55e',
        stroke: '#16a34a',
        strokeWidth: 1,
        name: HANDLE_NAME,
    });
    pushHandle(rotHandle);
    pushHandle(
        new Konva.Text({
            x: rotCenter.x - 7,
            y: rotCenter.y - 7,
            text: '↻',
            fontSize: 13,
            fill: '#fff',
            listening: false,
            name: HANDLE_NAME,
        }),
    );
    addRotationDrag(rotHandle, group);
}

/**
 * @param {import('konva').Group} g
 * @param {string} key
 * @param {*} val
 */
function applyObjectPanelAttrUpdate(g, key, val) {
    if (key === 'ticket_type' || key === 'category') {
        val = typeof val === 'string' && val.trim() !== '' ? val.trim() : null;
        if (key === 'ticket_type') {
            g.setAttr('category', null);
        } else {
            g.setAttr('ticket_type', null);
        }
    }
    if (g.getAttr('objectType') === 'text') {
        const t = g.findOne('.text-node');
        if (key === 'textFill' && t) {
            const c = String(val || '').trim() || '#374151';
            t.fill(c);
        } else if (key === 'textFontSize' && t) {
            const n = Math.max(8, Math.min(144, Math.round(Number(val) || 14)));
            t.fontSize(n);
        } else {
            g.setAttr(key, val);
        }
        store.mainLayer?.batchDraw();
        refreshSelectionHandles();
        recordSnapshotDebounced();
        return;
    }
    if (g.getAttr('objectType') === 'shape') {
        if (SHAPE_REBUILD_KEYS.has(key)) {
            const v = clampShapeDimFt(val);
            const st = g.getAttr('shapeType');
            if (st === 'circle' || st === 'triangle') {
                g.setAttr('shapeWidthFt', v);
                g.setAttr('shapeHeightFt', v);
            } else {
                g.setAttr(key, v);
            }
            rebuildShapeVisuals(g);
        } else if (SHAPE_STYLE_KEYS.has(key)) {
            g.setAttr(key, val);
            rebuildShapeVisuals(g);
        } else {
            g.setAttr(key, val);
        }
        store.mainLayer?.batchDraw();
        refreshSelectionHandles();
        recordSnapshotDebounced();
        return;
    }
    if (g.getAttr('objectType') === 'table') {
        if (key === 'label') {
            g.setAttr('label', val);
            const lbl = g.findOne('.table-label');
            if (lbl) {
                lbl.text(val || 'Table');
            }
        } else if (key === 'chairs') {
            g.setAttr('chairs', Math.max(0, Math.min(99, Math.round(Number(val) || 0))));
        } else if (key === 'tableLabelVisible' || key === 'tableAutoRadius') {
            g.setAttr(key, !!val);
        } else if (key === 'seatLabelStart') {
            g.setAttr(key, Math.max(1, Math.min(9999, Math.trunc(Number(val) || 1))));
        } else {
            g.setAttr(key, val);
        }
        if (TABLE_REBUILD_KEYS.has(key)) {
            rebuildTableVisuals(g);
        }
    } else {
        g.setAttr(key, val);
    }
    if (g.getAttr('objectType') === 'row' && ROW_REBUILD_KEYS.has(key)) {
        rebuildRowVisuals(g);
    }
    store.mainLayer?.batchDraw();
    refreshSelectionHandles();
    recordSnapshotDebounced();
}

function createPanelApi(group) {
    return {
        onDeselect: deselectAll,
        onRotation: (g, deg) => {
            g.rotation(deg);
            store.mainLayer?.batchDraw();
            selectObject(g);
            recordSnapshotDebounced();
        },
        onUpdateGroupAttr: (g, key, val) => {
            applyObjectPanelAttrUpdate(g, key, val);
        },
        refreshRowPanel: () => {
            renderRightPanel(group, createPanelApi(group));
            refreshSelectionHandles();
        },
    };
}

/**
 * @param {import('konva').Group[]} rowGroups
 */
function createMultiRowPanelApi(rowGroups) {
    return {
        onDeselect: deselectAll,
        onRotation: () => {},
        onUpdateGroupAttr: (g, key, val) => {
            applyObjectPanelAttrUpdate(g, key, val);
        },
        refreshRowPanel: () => {
            renderRowGroupPanel(rowGroups, createMultiRowPanelApi(rowGroups));
            refreshSelectionHandles();
        },
    };
}

export function selectObjects(groups) {
    if (store.readOnly) {
        deselectAll();
        return;
    }
    const uniq = [...new Set(groups.filter(Boolean))];
    if (uniq.length === 0) {
        deselectAll();
        return;
    }
    clearHandles();
    store.selectedNodes = uniq;
    store.selectedNode = uniq[0] ?? null;

    if (uniq.length === 1) {
        const group = uniq[0];
        const type = group.getAttr('objectType');

        if (type === 'row') {
            applyDefaultRowAttrs(group);
            if (!group.find('.seat-unit').length) {
                rebuildRowVisuals(group);
            }
            drawRowHandles(group);
        } else if (type === 'table') {
            applyDefaultTableAttrs(group);
            rebuildTableVisuals(group);
            drawTableHandles(group);
        } else if (type === 'shape') {
            applyDefaultShapeAttrs(group);
            rebuildShapeVisuals(group);
            drawShapeWithResizeHandles(group);
        } else if (type === 'text' || type === 'tag') {
            drawShapeHandles(group);
        }

        renderRightPanel(group, createPanelApi(group));
    } else {
        const allRows = uniq.every((g) => g.getAttr('objectType') === 'row');
        if (allRows) {
            uniq.forEach((g) => applyDefaultRowAttrs(g));
        }
        drawMultiSelectionChrome(uniq);
        if (allRows) {
            renderRowGroupPanel(uniq, createMultiRowPanelApi(uniq));
        } else {
            renderMultiSelectPanel(uniq.length, {
                onDeselect: deselectAll,
                onDeleteAll: deleteSelectedObject,
                onDuplicateAll: duplicateSelectedObject,
            });
        }
    }

    selectionLayer?.batchDraw();
}

export function selectObject(group) {
    if (!group) {
        deselectAll();
        return;
    }
    selectObjects([group]);
}

export function deselectAll() {
    store.selectedNode = null;
    store.selectedNodes = [];
    clearHandles();
    clearRightPanel();
    selectionLayer?.batchDraw();
}

export function deleteSelectedObject() {
    if (store.readOnly) {
        return;
    }
    const nodes = [...store.selectedNodes];
    if (!nodes.length) {
        return;
    }
    nodes.forEach((node) => node.destroy());
    const remove = new Set(nodes);
    store.objects = store.objects.filter((o) => !remove.has(o));
    deselectAll();
    store.mainLayer?.batchDraw();
    recordSnapshot();
}

export function duplicateSelectedObject() {
    if (store.readOnly) {
        return;
    }
    const nodes = [...store.selectedNodes];
    if (!nodes.length) {
        return;
    }
    const clones = [];
    nodes.forEach((node) => {
        const clone = node.clone({ id: generateId() });
        clone.x(node.x() + 20);
        clone.y(node.y() + 20);
        clone.draggable(true);
        rebindPlacedGroup(clone);
        store.mainLayer.add(clone);
        clone.moveToTop();
        store.objects.push(clone);
        clampGroupToRoom(clone);
        clones.push(clone);
    });
    store.mainLayer.batchDraw();
    selectObjects(clones);
    recordSnapshot();
}

function initContextMenu() {
    const menu = document.getElementById('context-menu');
    if (!menu) {
        return;
    }

    store.stage?.on('contextmenu', (e) => {
        e.evt.preventDefault();
        if (store.readOnly) {
            menu.classList.add('d-none');
            return;
        }
        const target = e.target;
        if (isFloorTarget(target)) {
            menu.classList.add('d-none');
            return;
        }
        let node = target;
        while (node && node !== store.stage && !node.getAttr?.('objectType')) {
            node = node.getParent();
        }
        if (!node || !node.getAttr?.('objectType')) {
            menu.classList.add('d-none');
            return;
        }
        const keepMulti = store.selectedNodes.length > 1 && store.selectedNodes.includes(node);
        if (!keepMulti) {
            selectObject(node);
        }
        menu.style.left = `${e.evt.clientX}px`;
        menu.style.top = `${e.evt.clientY}px`;
        menu.classList.remove('d-none');
    });

    document.addEventListener('click', () => menu.classList.add('d-none'));

    menu.addEventListener('click', (e) => {
        const li = e.target.closest('[data-action]');
        if (!li) {
            return;
        }
        const action = li.dataset.action;
        const sels = [...store.selectedNodes];
        if (!sels.length) {
            return;
        }
        if (action === 'delete') {
            deleteSelectedObject();
        } else if (action === 'duplicate') {
            duplicateSelectedObject();
        } else if (action === 'bring-front') {
            sels.forEach((s) => s.moveToTop());
            store.mainLayer?.batchDraw();
            refreshSelectionHandles();
            recordSnapshot();
        } else if (action === 'send-back') {
            sels.forEach((s) => s.moveToBottom());
            store.mainLayer?.findOne('.room-bg')?.moveToBottom();
            store.mainLayer?.find('.grid-dot').forEach((d) => d.moveToBottom());
            store.mainLayer?.findOne('.room-bg')?.moveToBottom();
            store.mainLayer?.batchDraw();
            refreshSelectionHandles();
            recordSnapshot();
        }
        menu.classList.add('d-none');
    });
}

const MARQUEE_MIN_PX = 5;

function initMarquee() {
    let start = null;
    let rect = null;

    store.stage?.on('mousedown.marquee', (e) => {
        if (store.readOnly) {
            return;
        }
        const tab = store.activeSidebarTab;
        if (tab !== 'marquee' && tab !== 'select') {
            return;
        }
        if (!isFloorTarget(e.target)) {
            return;
        }
        if (e.evt.button !== 0) {
            return;
        }
        start = store.stage.getPointerPosition();
        rect = new Konva.Rect({
            x: start.x,
            y: start.y,
            width: 0,
            height: 0,
            stroke: '#2563eb',
            dash: [4, 4],
            fill: 'rgba(37,99,235,0.08)',
            name: HANDLE_NAME,
        });
        selectionLayer.add(rect);
        activeHandles.push(rect);
    });

    store.stage?.on('mousemove.marquee', () => {
        if (!start || !rect) {
            return;
        }
        const p = store.stage.getPointerPosition();
        if (!p) {
            return;
        }
        rect.x(Math.min(start.x, p.x));
        rect.y(Math.min(start.y, p.y));
        rect.width(Math.abs(p.x - start.x));
        rect.height(Math.abs(p.y - start.y));
        selectionLayer.batchDraw();
    });

    store.stage?.on('mouseup.marquee', () => {
        if (!start || !rect) {
            return;
        }
        const rw = rect.width();
        const rh = rect.height();
        const bigEnough = rw >= MARQUEE_MIN_PX || rh >= MARQUEE_MIN_PX;
        const box = bigEnough ? rect.getClientRect({ relativeTo: store.stage }) : null;
        rect.destroy();
        activeHandles.pop();
        rect = null;
        start = null;
        selectionLayer.batchDraw();

        store.suppressPlacementAfterMarquee = true;

        if (!bigEnough || !box) {
            return;
        }

        const pickedSet = new Set();
        for (const obj of store.objects) {
            const br = getPlacedObjectBBoxInStage(obj);
            if (Konva.Util.haveIntersection(box, br)) {
                pickedSet.add(obj);
            }
        }
        const ordered = store.mainLayer
            .getChildren()
            .filter((c) => c.getAttr?.('objectType') && pickedSet.has(c));
        if (ordered.length) {
            store.suppressNextStageClick = true;
            selectObjects(ordered);
        } else {
            deselectAll();
        }
    });
}

function initDeleteKey() {
    document.addEventListener('keydown', (e) => {
        if (store.readOnly) {
            return;
        }
        if (!['Delete', 'Backspace'].includes(e.key)) {
            return;
        }
        const t = document.activeElement?.tagName;
        if (t === 'INPUT' || t === 'TEXTAREA' || t === 'SELECT') {
            return;
        }
        if (store.selectedNodes.length) {
            e.preventDefault();
            deleteSelectedObject();
        }
    });
}

export function initSelection() {
    if (!store.stage) {
        return;
    }
    selectionLayer = new Konva.Layer({ name: 'selection' });
    store.stage.add(selectionLayer);
    store.selectionLayer = selectionLayer;
    selectionLayer.moveToTop();

    initContextMenu();
    initMarquee();
    initDeleteKey();

    store.mainLayer?.on('dragend', (evt) => {
        let t = evt.target;
        while (t && t !== store.mainLayer && !t.getAttr?.('objectType')) {
            t = t.getParent();
        }
        if (!t?.getAttr?.('objectType')) {
            return;
        }
        if (store.selectedNodes.length > 1 && store.selectedNodes.includes(t)) {
            store.selectedNodes.forEach((g) => clampGroupToRoom(g));
        } else {
            clampGroupToRoom(t);
        }
        recordSnapshot();
        if (store.selectedNodes.includes(t)) {
            refreshSelectionHandles();
        }
    });
}
