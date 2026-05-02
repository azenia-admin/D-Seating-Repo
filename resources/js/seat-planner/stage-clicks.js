import Konva from 'konva';
import { store } from './store.js';
import {
    getRelativePointerPosition,
    placeObject,
    createShapeGroup,
    clampShapeDimFt,
    SHAPE_SIZE_MIN_FT,
} from './placement.js';
import { deselectAll, selectObject } from './selection.js';
import { recordSnapshot } from './history.js';
import { clampGroupToRoom } from './room-bounds.js';
import { updateCursor } from './cursor.js';
import { FOOT_TO_PX } from './constants.js';

const SHAPE_DRAW_CLICK_PX = 4;

function isFloorTarget(target) {
    if (!target || target === store.stage) {
        return true;
    }
    const n = typeof target.name === 'function' ? target.name() : '';
    return n === 'room-bg' || n === 'grid-dot';
}

let shapeDrawState = null;
let shapeDrawEscape = null;
/** Skip redundant mousedown right after pointerdown (same gesture). */
let suppressMouseDownUntil = 0;

function clearShapeDrawPreview() {
    shapeDrawState?.preview?.destroy();
    if (shapeDrawState) {
        shapeDrawState.preview = null;
    }
    store.mainLayer?.batchDraw();
}

/** Tear down an in-progress drag only (keeps mainLayer pointerdown/mousedown bind). */
function endShapeDragSession() {
    if (shapeDrawEscape) {
        document.removeEventListener('keydown', shapeDrawEscape);
        shapeDrawEscape = null;
    }
    window.removeEventListener('pointerup', shapeDrawWindowUp);
    window.removeEventListener('pointercancel', shapeDrawWindowUp);
    window.removeEventListener('mouseup', shapeDrawWindowUp);
    store.mainLayer?.off('.shapedrag');
    store.stage?.off('.shapedrag');
    clearShapeDrawPreview();
    shapeDrawState = null;
    updateCursor();
}

export function cancelShapeDraw() {
    endShapeDragSession();
}

function shapeDrawWindowUp() {
    if (!shapeDrawState) {
        return;
    }
    finishShapeDraw(getRelativePointerPosition());
}

function finishShapeDraw(endLayer) {
    const st = shapeDrawState;
    if (!st || !store.activeTool || store.activeTool.type !== 'shape') {
        cancelShapeDraw();
        return;
    }
    const tool = store.activeTool;
    const start = st.start;
    const dx = endLayer.x - start.x;
    const dy = endLayer.y - start.y;
    const dist = Math.hypot(dx, dy);

    cancelShapeDraw();

    store.suppressPlacementClick = true;

    if (dist < SHAPE_DRAW_CLICK_PX) {
        placeObject(start);
        return;
    }

    const minX = Math.min(start.x, endLayer.x);
    const maxX = Math.max(start.x, endLayer.x);
    const minY = Math.min(start.y, endLayer.y);
    const maxY = Math.max(start.y, endLayer.y);
    let wFt = Math.max(SHAPE_SIZE_MIN_FT, (maxX - minX) / FOOT_TO_PX);
    let hFt = Math.max(SHAPE_SIZE_MIN_FT, (maxY - minY) / FOOT_TO_PX);
    wFt = clampShapeDimFt(wFt);
    hFt = clampShapeDimFt(hFt);

    if (tool.subtype === 'circle' || tool.subtype === 'triangle') {
        const s = Math.max(wFt, hFt);
        wFt = hFt = s;
    }

    const cx = (minX + maxX) / 2;
    const cy = (minY + maxY) / 2;
    const group = createShapeGroup({ x: cx, y: cy }, tool, wFt, hFt);
    store.mainLayer.add(group);
    group.moveToTop();
    store.objects.push(group);
    clampGroupToRoom(group);
    store.mainLayer.batchDraw();
    selectObject(group);
    recordSnapshot();
}

function tryBeginShapeDraw(e) {
    if (store.readOnly) {
        return;
    }
    if (store.placementMode || store.activeSidebarTab === 'marquee') {
        return;
    }
    const tool = store.activeTool;
    if (!tool || tool.type !== 'shape') {
        return;
    }
    if (e.evt.button != null && e.evt.button !== 0) {
        return;
    }
    const name = typeof e.target.name === 'function' ? e.target.name() : '';
    if (name === 'selection-handle') {
        return;
    }
    const floor =
        e.target === store.stage ||
        e.target === store.mainLayer ||
        isFloorTarget(e.target);
    if (!floor) {
        return;
    }
    e.cancelBubble = true;
    endShapeDragSession();

    const start = getRelativePointerPosition();
    shapeDrawState = { start, preview: null };

    const preview = new Konva.Rect({
        x: start.x,
        y: start.y,
        width: 0,
        height: 0,
        stroke: '#2563eb',
        strokeWidth: 1.5,
        dash: [6, 4],
        fill: 'rgba(37, 99, 235, 0.08)',
        listening: false,
        name: 'shape-draw-preview',
    });
    store.mainLayer.add(preview);
    preview.moveToTop();
    shapeDrawState.preview = preview;

    const movePreview = () => {
        if (!shapeDrawState?.preview) {
            return;
        }
        const p = getRelativePointerPosition();
        const minX = Math.min(shapeDrawState.start.x, p.x);
        const maxX = Math.max(shapeDrawState.start.x, p.x);
        const minY = Math.min(shapeDrawState.start.y, p.y);
        const maxY = Math.max(shapeDrawState.start.y, p.y);
        shapeDrawState.preview.setAttrs({
            x: minX,
            y: minY,
            width: maxX - minX,
            height: maxY - minY,
        });
        store.mainLayer?.batchDraw();
    };

    store.mainLayer?.on('mousemove.shapedrag', movePreview);
    store.mainLayer?.on('touchmove.shapedrag', movePreview);
    store.stage?.on('pointermove.shapedrag', movePreview);

    window.addEventListener('pointerup', shapeDrawWindowUp);
    window.addEventListener('pointercancel', shapeDrawWindowUp);
    window.addEventListener('mouseup', shapeDrawWindowUp);

    shapeDrawEscape = (ev) => {
        if (ev.key === 'Escape') {
            cancelShapeDraw();
        }
    };
    document.addEventListener('keydown', shapeDrawEscape);
}

/**
 * Room hits live on mainLayer; stage-only pointerdown misses some browsers.
 */
function initShapeDragDraw() {
    const ml = store.mainLayer;
    if (!ml) {
        return;
    }

    ml.on('pointerdown.shapestart', (e) => {
        suppressMouseDownUntil = performance.now() + 45;
        tryBeginShapeDraw(e);
    });

    ml.on('mousedown.shapestart', (e) => {
        if (performance.now() < suppressMouseDownUntil) {
            return;
        }
        tryBeginShapeDraw(e);
    });
}

/**
 * Single routing point for stage clicks: placement vs deselect.
 */
export function initStageClickRouter() {
    initShapeDragDraw();

    store.stage?.on('click.sp-router', (e) => {
        if (store.readOnly) {
            return;
        }
        if (store.suppressNextStageClick) {
            store.suppressNextStageClick = false;
            return;
        }
        if (store.suppressPlacementClick) {
            store.suppressPlacementClick = false;
            return;
        }
        const skipPlacementOnce = store.suppressPlacementAfterMarquee;
        if (skipPlacementOnce) {
            store.suppressPlacementAfterMarquee = false;
        }
        const name = typeof e.target.name === 'function' ? e.target.name() : '';
        if (name === 'selection-handle') {
            return;
        }
        if (store.placementMode) {
            return;
        }
        if (store.activeSidebarTab === 'marquee') {
            return;
        }

        const floor = e.target === store.stage || isFloorTarget(e.target);
        if (!floor) {
            return;
        }

        const tool = store.activeTool;
        if (
            !skipPlacementOnce &&
            tool?.type &&
            ['row', 'table', 'shape', 'chair', 'text', 'tag'].includes(tool.type)
        ) {
            if (tool.type === 'shape') {
                return;
            }
            placeObject(getRelativePointerPosition());
            return;
        }

        deselectAll();
    });
}
