import { store } from './store.js';

/**
 * Pointer position in mainLayer coordinates (room space).
 */
export function getRelativePointerPosition() {
    const pointer = store.stage?.getPointerPosition();
    if (!pointer || !store.mainLayer) {
        return { x: 0, y: 0 };
    }
    const layer = store.mainLayer;
    const scale = layer.scaleX() || 1;
    const pos = layer.position();
    return {
        x: (pointer.x - pos.x) / scale,
        y: (pointer.y - pos.y) / scale,
    };
}
