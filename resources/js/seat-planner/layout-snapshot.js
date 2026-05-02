import Konva from 'konva';
import { buildKonvaChildrenFromReactFurniture } from '../seat-planner-react/react-furniture-konva-bridge';
import { redrawRoomUnderlayPreserveView, syncZoomUiFromMainLayer } from './canvas.js';
import { ZOOM_MAX, ZOOM_MIN } from './constants.js';
import { syncPlannerIdCounterFromLayer } from './utils.js';

/** Bumped when the top-level snapshot shape changes (for forward-compatible loaders). */
export const LAYOUT_SCHEMA_VERSION = 1;

/**
 * @param {import('konva').Node} node
 */
function shouldSerializeChild(node) {
    if (typeof node.name === 'function' && node.name() === 'sp-multi-guide') {
        return false;
    }
    return true;
}

/**
 * Only persist placed designer objects — not the room rect or thousands of grid dots.
 * Including every `.grid-dot` breaks Laravel validation (`children` max) for larger rooms (e.g. 200'+).
 * @param {import('konva').Node} node
 */
function isUserPlacedSceneNode(node) {
    return Boolean(typeof node.getAttr === 'function' && node.getAttr('objectType'));
}

/**
 * Full Konva snapshot for DB round-trip (matches undo/redo format).
 * @param {typeof import('./store.js').store} store
 * @returns {string | null}
 */
export function serializePlannerLayout(store) {
    const ml = store.mainLayer;
    if (!ml) {
        return null;
    }
    const children = ml
        .getChildren()
        .filter((c) => shouldSerializeChild(c) && isUserPlacedSceneNode(c))
        .map((c) => c.toObject());
    return JSON.stringify({
        layoutVersion: LAYOUT_SCHEMA_VERSION,
        roomWidth: store.roomWidth,
        roomHeight: store.roomHeight,
        layerX: ml.x(),
        layerY: ml.y(),
        scaleX: ml.scaleX(),
        scaleY: ml.scaleY(),
        children,
    });
}

function syncRoomLabel(store) {
    const label = document.getElementById('room-dimensions');
    if (label) {
        label.textContent = `${store.roomWidth}' × ${store.roomHeight}'`;
    }
}

function syncStoreObjects(store) {
    store.objects = store.mainLayer.getChildren().filter((n) => n.getAttr?.('objectType'));
}

function clampHistoryScale(val, fallback) {
    const n = Number(val);
    if (!Number.isFinite(n)) {
        return fallback;
    }
    return Math.min(ZOOM_MAX, Math.max(ZOOM_MIN, n));
}

/**
 * Restore canvas from JSON string (organizer load or undo).
 * @param {typeof import('./store.js').store} store
 * @param {string} jsonStr
 * @param {{ beforeRestore?: () => void, afterRestore?: () => void, rebindAll?: () => void }} hooks
 * @param {{ resetView?: boolean }} [options] When `resetView` is true (public buyer map), ignore saved layer pan/zoom from JSON so fit logic starts from a neutral transform.
 */
export function applyPlannerLayout(store, jsonStr, hooks = {}, options = {}) {
    if (!store.mainLayer) {
        return;
    }
    const data = JSON.parse(jsonStr);
    if (Array.isArray(data.reactFurniture) && data.reactFurniture.length > 0) {
        const rw = Number(data.roomWidth);
        const rh = Number(data.roomHeight);
        data.children = buildKonvaChildrenFromReactFurniture(
            data.reactFurniture,
            Number.isFinite(rw) ? rw : 90,
            Number.isFinite(rh) ? rh : 90,
        );
    }
    const rw = Number(data.roomWidth);
    const rh = Number(data.roomHeight);
    if (Number.isFinite(rw) && rw >= 10 && rw <= 500) {
        store.roomWidth = rw;
    }
    if (Number.isFinite(rh) && rh >= 10 && rh <= 500) {
        store.roomHeight = rh;
    }
    syncRoomLabel(store);

    hooks.beforeRestore?.();

    const ml = store.mainLayer;
    const fallbackPos = { x: ml.x(), y: ml.y() };
    const fallbackSx = ml.scaleX();
    const fallbackSy = ml.scaleY();

    ml.destroyChildren();

    const resetView = Boolean(options.resetView);
    if (resetView) {
        ml.position({ x: 0, y: 0 });
        ml.scale({ x: 1, y: 1 });
        ml.offsetX(0);
        ml.offsetY(0);
        ml.rotation(0);
    } else {
        const lx = Number(data.layerX);
        const ly = Number(data.layerY);
        ml.position({
            x: Number.isFinite(lx) ? lx : fallbackPos.x,
            y: Number.isFinite(ly) ? ly : fallbackPos.y,
        });
        const sx = clampHistoryScale(data.scaleX, fallbackSx);
        const sy = clampHistoryScale(data.scaleY, fallbackSy);
        ml.scale({ x: sx, y: sy });
    }

    const children = Array.isArray(data.children) ? data.children : [];
    for (const child of children) {
        try {
            const node = Konva.Node.create(child);
            ml.add(node);
        } catch (err) {
            console.error('Seat planner: node restore failed', err);
        }
    }

    // Rebuild floor + grid from store dimensions (compact saves omit dots; legacy saves may include room — dedupe without resetting pan/zoom).
    redrawRoomUnderlayPreserveView();

    syncStoreObjects(store);
    syncPlannerIdCounterFromLayer(ml);
    hooks.rebindAll?.();
    syncZoomUiFromMainLayer();
    hooks.afterRestore?.();
    ml.batchDraw();
    store.stage?.batchDraw();
}
