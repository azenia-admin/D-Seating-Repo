import Konva from 'konva';
import { store } from './store.js';
import { SEAT_RADIUS } from './constants.js';
import { getRelativePointerPosition } from './pointer.js';
import { placeRowAt, getSelectHandler } from './placement.js';
import { updateCursor } from './cursor.js';
import { recordSnapshot, recordSnapshotIfChanged } from './history.js';
import { clampGroupToRoom } from './room-bounds.js';

const ROW_PREVIEW_SPACING = 20;

let multiRowState = null;
let multiRowPreviewGroup = null;
let multiGuideGroup = null;
let multiEscape = null;

let customRowState = null;
let customRowPreview = null;
let customEscape = null;

function isFloorTarget(target) {
    if (!target || target === store.stage) {
        return true;
    }
    const n = typeof target.name === 'function' ? target.name() : '';
    return n === 'room-bg' || n === 'grid-dot';
}

function getGuideGroup() {
    if (!store.mainLayer) {
        return null;
    }
    let g = store.mainLayer.findOne('.sp-multi-guide');
    if (!g) {
        g = new Konva.Group({ name: 'sp-multi-guide', listening: false });
        store.mainLayer.add(g);
    }
    g.moveToTop();
    return g;
}

function clearMultiRowPreview() {
    multiRowPreviewGroup?.destroy();
    multiRowPreviewGroup = null;
}

export function cancelMultiRowTool() {
    if (multiEscape) {
        document.removeEventListener('keydown', multiEscape);
        multiEscape = null;
    }
    store.stage?.off('.multirow');
    clearMultiRowPreview();
    multiGuideGroup?.destroy();
    multiGuideGroup = null;
    multiRowState = null;
    store.placementMode = null;
    store.mainLayer?.batchDraw();
    updateCursor();
}

export function startMultiRowTool() {
    cancelMultiRowTool();
    cancelCustomRowTool();
    store.activeTool = null;
    store.placementMode = 'multiRow';
    // Ensure switching tools creates a clean undo boundary.
    recordSnapshotIfChanged();
    multiRowState = { step: 'start', points: [] };
    updateCursor();

    multiEscape = (e) => {
        if (e.key === 'Escape') {
            cancelMultiRowTool();
        }
    };
    document.addEventListener('keydown', multiEscape);

    store.stage?.on('click.multirow', (e) => {
        if (!multiRowState || !store.mainLayer) {
            return;
        }
        if (!isFloorTarget(e.target)) {
            return;
        }
        const pos = getRelativePointerPosition();

        if (multiRowState.step === 'start') {
            multiRowState.points = [pos];
            multiRowState.step = 'end';
            multiGuideGroup = getGuideGroup();
            multiGuideGroup?.add(
                new Konva.Circle({
                    x: pos.x,
                    y: pos.y,
                    radius: 4,
                    fill: '#2563eb',
                    listening: false,
                }),
            );
            multiGuideGroup?.getLayer()?.batchDraw();
        } else if (multiRowState.step === 'end') {
            multiRowState.points.push(pos);
            multiRowState.step = 'perpendicular';
            const [a, b] = multiRowState.points;
            multiGuideGroup?.add(
                new Konva.Line({
                    points: [a.x, a.y, b.x, b.y],
                    stroke: '#2563eb',
                    strokeWidth: 2,
                    listening: false,
                }),
            );
            multiGuideGroup?.getLayer()?.batchDraw();
        } else if (multiRowState.step === 'perpendicular') {
            finalizeMultiRows();
            cancelMultiRowTool();
        }
    });

    store.stage?.on('mousemove.multirow', () => {
        if (multiRowState?.step === 'perpendicular') {
            updateMultiRowPreview();
        }
    });
}

function buildRowPreview(x, y, seats, angleDeg) {
    const spacing = SEAT_RADIUS * 2 + 2;
    const totalW = seats * spacing - 2;
    const half = totalW / 2;
    const group = new Konva.Group({ x, y, rotation: angleDeg, opacity: 0.55, listening: false });
    for (let i = 0; i < seats; i++) {
        group.add(
            new Konva.Circle({
                x: -half + SEAT_RADIUS + i * spacing,
                y: 0,
                radius: SEAT_RADIUS,
                fill: '#e0f2fe',
                stroke: '#3b82f6',
                strokeWidth: 1,
                dash: [3, 2],
                listening: false,
            }),
        );
    }
    return group;
}

function updateMultiRowPreview() {
    if (!multiRowState?.points?.[1] || !store.mainLayer) {
        return;
    }
    const [start, end] = multiRowState.points;
    const mousePos = getRelativePointerPosition();
    const dx = end.x - start.x;
    const dy = end.y - start.y;
    const len = Math.hypot(dx, dy);
    if (len < 1) {
        return;
    }
    const perpX = -dy / len;
    const perpY = dx / len;
    const mx = mousePos.x - start.x;
    const my = mousePos.y - start.y;
    const perpDist = mx * perpX + my * perpY;
    const rowCount = Math.max(1, Math.min(20, Math.round(Math.abs(perpDist) / ROW_PREVIEW_SPACING)));
    const direction = perpDist >= 0 ? 1 : -1;

    clearMultiRowPreview();
    multiRowPreviewGroup = new Konva.Group({ listening: false });
    const seatPitch = SEAT_RADIUS * 2 + 2;
    const seatsPerRow = Math.max(2, Math.min(40, Math.round(len / seatPitch)));
    const angle = (Math.atan2(dy, dx) * 180) / Math.PI;

    for (let r = 0; r < rowCount; r++) {
        const ox = perpX * r * ROW_PREVIEW_SPACING * direction;
        const oy = perpY * r * ROW_PREVIEW_SPACING * direction;
        multiRowPreviewGroup.add(buildRowPreview(start.x + ox, start.y + oy, seatsPerRow, angle));
    }
    store.mainLayer.add(multiRowPreviewGroup);
    multiRowPreviewGroup.moveToTop();
    store.mainLayer.batchDraw();

    multiRowState.previewRowCount = rowCount;
    multiRowState.previewSeats = seatsPerRow;
    multiRowState.previewDir = direction;
}

function finalizeMultiRows() {
    if (!multiRowState?.points?.[1] || !store.mainLayer) {
        return;
    }
    const [start, end] = multiRowState.points;
    const dx = end.x - start.x;
    const dy = end.y - start.y;
    const len = Math.hypot(dx, dy);
    if (len < 1) {
        return;
    }
    const perpX = -dy / len;
    const perpY = dx / len;
    const rowCount = multiRowState.previewRowCount || 1;
    const direction = multiRowState.previewDir || 1;
    const seats = multiRowState.previewSeats || 5;
    const angle = (Math.atan2(dy, dx) * 180) / Math.PI;

    clearMultiRowPreview();

    let last = null;
    for (let r = 0; r < rowCount; r++) {
        const ox = perpX * r * ROW_PREVIEW_SPACING * direction;
        const oy = perpY * r * ROW_PREVIEW_SPACING * direction;
        const g = placeRowAt({ x: start.x + ox, y: start.y + oy }, { type: 'row', seats }, angle);
        if (g) {
            store.mainLayer.add(g);
            g.moveToTop();
            store.objects.push(g);
            clampGroupToRoom(g);
            last = g;
        }
    }
    store.mainLayer.batchDraw();
    const sel = getSelectHandler();
    if (last && typeof sel === 'function') {
        sel(last);
    }
    recordSnapshot();
}

export function cancelCustomRowTool() {
    if (customEscape) {
        document.removeEventListener('keydown', customEscape);
        customEscape = null;
    }
    store.stage?.off('.customrow');
    customRowPreview?.destroy();
    customRowPreview = null;
    customRowState = null;
    store.placementMode = null;
    updateCursor();
}

export function startCustomRowTool() {
    cancelCustomRowTool();
    cancelMultiRowTool();
    store.activeTool = null;
    store.placementMode = 'customRow';
    // Ensure switching tools creates a clean undo boundary.
    recordSnapshotIfChanged();
    updateCursor();

    customEscape = (e) => {
        if (e.key === 'Escape') {
            cancelCustomRowTool();
        }
    };
    document.addEventListener('keydown', customEscape);

    store.stage?.on('mousedown.customrow', (e) => {
        if (e.evt.button !== 0) {
            return;
        }
        if (!isFloorTarget(e.target)) {
            return;
        }
        const pos = getRelativePointerPosition();
        customRowState = { start: pos, dragging: true };
    });

    store.stage?.on('mousemove.customrow', () => {
        if (!customRowState?.dragging) {
            return;
        }
        updateCustomRowPreview();
    });

    store.stage?.on('mouseup.customrow', () => {
        if (!customRowState?.dragging) {
            return;
        }
        finalizeCustomRow();
        cancelCustomRowTool();
    });
}

function updateCustomRowPreview() {
    if (!customRowState?.start || !store.mainLayer) {
        return;
    }
    const mousePos = getRelativePointerPosition();
    const { start } = customRowState;
    const dx = mousePos.x - start.x;
    const dy = mousePos.y - start.y;
    const len = Math.hypot(dx, dy);
    const seatPitch = SEAT_RADIUS * 2 + 2;
    const seats = Math.max(1, Math.round(len / seatPitch));
    const angle = (Math.atan2(dy, dx) * 180) / Math.PI;
    customRowPreview?.destroy();
    customRowPreview = buildRowPreview(start.x, start.y, seats, angle);
    customRowPreview.opacity(0.75);
    store.mainLayer.add(customRowPreview);
    customRowPreview.moveToTop();
    store.mainLayer.batchDraw();
    customRowState.seats = seats;
    customRowState.angle = angle;
}

function finalizeCustomRow() {
    if (!customRowState?.start || !store.mainLayer) {
        return;
    }
    customRowPreview?.destroy();
    customRowPreview = null;
    const seats = customRowState.seats || 3;
    const angle = customRowState.angle || 0;
    const g = placeRowAt(customRowState.start, { type: 'row', seats }, angle);
    if (g) {
        store.mainLayer.add(g);
        g.moveToTop();
        store.objects.push(g);
        clampGroupToRoom(g);
        store.mainLayer.batchDraw();
        const sel = getSelectHandler();
        if (typeof sel === 'function') {
            sel(g);
        }
        recordSnapshot();
    }
}
