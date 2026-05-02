import { store } from './store.js';
import { deselectAll } from './selection.js';
import { rebindPlacedGroup } from './placement.js';
import { cancelCustomRowTool, cancelMultiRowTool } from './placement-advanced.js';
import { cancelShapeDraw } from './stage-clicks.js';

/**
 * Lock the seat planner after publish (or when loading an already-published layout).
 */
export function applySeatPlannerReadOnlyMode() {
    if (store.readOnly) {
        return;
    }
    store.readOnly = true;
    store.activeTool = null;
    store.placementMode = null;
    cancelMultiRowTool();
    cancelCustomRowTool();
    cancelShapeDraw();

    document.getElementById('seat-planner-app')?.classList.add('seat-planner-read-only');

    for (const id of ['btn-save', 'btn-publish-map', 'btn-clear-all', 'btn-dimensions']) {
        document.getElementById(id)?.classList.add('d-none');
    }
    document.getElementById('left-sidebar')?.classList.add('d-none');
    document.getElementById('right-panel')?.classList.add('d-none');

    deselectAll();
    for (const g of store.objects) {
        rebindPlacedGroup(g);
    }
}
