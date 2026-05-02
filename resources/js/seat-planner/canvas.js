import Konva from 'konva';
import { store } from './store.js';
import {
    FOOT_TO_PX,
    PAN_STEP,
    ZOOM_MAX,
    ZOOM_MIN,
    ZOOM_STEP,
} from './constants.js';
import { clearRoomGraphics, drawRoom } from './room.js';

export { getRelativePointerPosition } from './pointer.js';

let refreshHandles = () => {};

export function setSelectionRefreshHandler(fn) {
    refreshHandles = typeof fn === 'function' ? fn : () => {};
}

export function initCanvas() {
    const container = document.getElementById('konva-container');
    if (!container) {
        return;
    }

    const rect = container.getBoundingClientRect();
    const width = Math.max(1, Math.floor(rect.width));
    const height = Math.max(1, Math.floor(rect.height));

    const stage = new Konva.Stage({
        container,
        width,
        height,
        draggable: false,
    });

    const mainLayer = new Konva.Layer({ name: 'main' });
    stage.add(mainLayer);

    store.stage = stage;
    store.mainLayer = mainLayer;

    clearRoomGraphics(mainLayer);
    drawRoom(mainLayer);
    mainLayer.draw();

    fitRoomToView();

    initZoomControls();
    initPanControls();
    initMouseWheelZoom(container);
    initMiddleMousePan(container);

    const ro = new ResizeObserver(() => {
        if (!store.stage) {
            return;
        }
        const r = container.getBoundingClientRect();
        const w = Math.max(1, Math.floor(r.width));
        const h = Math.max(1, Math.floor(r.height));
        store.stage.width(w);
        store.stage.height(h);
        store.stage.batchDraw();
        refreshHandles();
    });
    ro.observe(container);
}

export function redrawRoom() {
    if (!store.mainLayer) {
        return;
    }
    clearRoomGraphics(store.mainLayer);
    drawRoom(store.mainLayer);
    store.mainLayer.draw();
    fitRoomToView();
    refreshHandles();
}

/** Rebuild floor + grid after loading a snapshot without resetting pan/zoom from JSON. */
export function redrawRoomUnderlayPreserveView() {
    if (!store.mainLayer) {
        return;
    }
    clearRoomGraphics(store.mainLayer);
    drawRoom(store.mainLayer);
    store.mainLayer.draw();
    refreshHandles();
}

export function fitRoomToView() {
    const { stage, mainLayer, roomWidth, roomHeight } = store;
    if (!stage || !mainLayer) {
        return;
    }

    const roomPxW = roomWidth * FOOT_TO_PX;
    const roomPxH = roomHeight * FOOT_TO_PX;

    const scaleX = (stage.width() * 0.85) / roomPxW;
    const scaleY = (stage.height() * 0.85) / roomPxH;
    const scale = Math.min(scaleX, scaleY);

    mainLayer.scale({ x: scale, y: scale });
    const offsetX = (stage.width() - roomPxW * scale) / 2;
    const offsetY = (stage.height() - roomPxH * scale) / 2;
    mainLayer.position({ x: offsetX, y: offsetY });

    store.zoomLevel = scale;
    updateZoomDisplay();
    mainLayer.batchDraw();
    refreshHandles();
}

function updateZoomDisplay() {
    const el = document.getElementById('zoom-level');
    if (!el) {
        return;
    }
    const pct = Math.round(store.zoomLevel * 1000) / 10;
    el.textContent = `${pct}%`;
}

/** Keep store.zoomLevel and the zoom label in sync with the main layer (e.g. after history restore). */
export function syncZoomUiFromMainLayer() {
    if (!store.mainLayer) {
        return;
    }
    store.zoomLevel = store.mainLayer.scaleX();
    updateZoomDisplay();
}

function zoom(factor) {
    const { mainLayer, stage } = store;
    if (!mainLayer || !stage) {
        return;
    }
    const oldScale = mainLayer.scaleX();
    const newScale = Math.min(ZOOM_MAX, Math.max(ZOOM_MIN, oldScale * factor));
    const centerX = stage.width() / 2;
    const centerY = stage.height() / 2;
    const oldPos = mainLayer.position();
    const ratio = newScale / oldScale;
    mainLayer.scale({ x: newScale, y: newScale });
    mainLayer.position({
        x: centerX - (centerX - oldPos.x) * ratio,
        y: centerY - (centerY - oldPos.y) * ratio,
    });
    store.zoomLevel = newScale;
    updateZoomDisplay();
    mainLayer.batchDraw();
    refreshHandles();
}

function zoomToPoint(factor, pointer) {
    const { mainLayer } = store;
    if (!mainLayer) {
        return;
    }
    const oldScale = mainLayer.scaleX();
    const newScale = Math.min(ZOOM_MAX, Math.max(ZOOM_MIN, oldScale * factor));
    const oldPos = mainLayer.position();
    const ratio = newScale / oldScale;
    mainLayer.scale({ x: newScale, y: newScale });
    mainLayer.position({
        x: pointer.x - (pointer.x - oldPos.x) * ratio,
        y: pointer.y - (pointer.y - oldPos.y) * ratio,
    });
    store.zoomLevel = newScale;
    updateZoomDisplay();
    mainLayer.batchDraw();
    refreshHandles();
}

function pan(dx, dy) {
    if (!store.mainLayer) {
        return;
    }
    const pos = store.mainLayer.position();
    store.mainLayer.position({ x: pos.x + dx, y: pos.y + dy });
    store.mainLayer.batchDraw();
    refreshHandles();
}

function initZoomControls() {
    const zoomIn = document.getElementById('zoom-in');
    const zoomOut = document.getElementById('zoom-out');
    zoomIn?.addEventListener('click', () => zoom(ZOOM_STEP));
    zoomOut?.addEventListener('click', () => zoom(1 / ZOOM_STEP));
}

function initPanControls() {
    document.querySelector('.pan-up')?.addEventListener('click', () => pan(0, -PAN_STEP));
    document.querySelector('.pan-down')?.addEventListener('click', () => pan(0, PAN_STEP));
    document.querySelector('.pan-left')?.addEventListener('click', () => pan(-PAN_STEP, 0));
    document.querySelector('.pan-right')?.addEventListener('click', () => pan(PAN_STEP, 0));
    document.querySelector('.pan-center')?.addEventListener('click', () => fitRoomToView());
}

function initMouseWheelZoom(container) {
    container.addEventListener(
        'wheel',
        (e) => {
            e.preventDefault();
            const factor = e.deltaY < 0 ? ZOOM_STEP : 1 / ZOOM_STEP;
            const rect = container.getBoundingClientRect();
            zoomToPoint(factor, { x: e.clientX - rect.left, y: e.clientY - rect.top });
        },
        { passive: false },
    );
}

function initMiddleMousePan(container) {
    let isPanning = false;
    let lastPos = { x: 0, y: 0 };

    container.addEventListener('mousedown', (e) => {
        if (e.button === 1) {
            isPanning = true;
            lastPos = { x: e.clientX, y: e.clientY };
            e.preventDefault();
        }
    });

    container.addEventListener('mousemove', (e) => {
        if (!isPanning || !store.mainLayer) {
            return;
        }
        const dx = e.clientX - lastPos.x;
        const dy = e.clientY - lastPos.y;
        const pos = store.mainLayer.position();
        store.mainLayer.position({ x: pos.x + dx, y: pos.y + dy });
        store.mainLayer.batchDraw();
        refreshHandles();
        lastPos = { x: e.clientX, y: e.clientY };
    });

    window.addEventListener('mouseup', () => {
        isPanning = false;
    });

    container.addEventListener('auxclick', (e) => {
        if (e.button === 1) {
            e.preventDefault();
        }
    });
}
