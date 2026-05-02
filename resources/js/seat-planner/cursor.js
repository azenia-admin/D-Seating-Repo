import { store } from './store.js';

/**
 * Updates konva container cursor based on active tool / tab.
 */
export function updateCursor() {
    const container = document.getElementById('konva-container');
    if (!container) {
        return;
    }

    if (store.placementMode === 'multiRow' || store.placementMode === 'customRow') {
        container.style.cursor = 'crosshair';
        return;
    }

    const tool = store.activeTool;
    if (!tool?.type) {
        container.style.cursor = 'default';
        return;
    }

    const crosshairTypes = ['row', 'table', 'shape', 'chair', 'text', 'tag'];
    container.style.cursor = crosshairTypes.includes(tool.type) ? 'crosshair' : 'default';
}
