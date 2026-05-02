import { store } from './store.js';
import { fitRoomToView } from './canvas.js';
import { cancelCustomRowTool, cancelMultiRowTool } from './placement-advanced.js';
import { undo, redo } from './history.js';
function cancelActivePlacementModes() {
    cancelMultiRowTool();
    cancelCustomRowTool();
    store.activeTool = null;
}

/**
 * @param {(tab: string) => void} switchSidebarTab
 */
export function initShortcuts(switchSidebarTab) {
    const onKeydown = (e) => {
        const ae = document.activeElement;
        const tag = ae?.tagName;
        if (['INPUT', 'TEXTAREA', 'SELECT'].includes(tag) || ae?.isContentEditable) {
            return;
        }

        if (store.readOnly) {
            if (e.key === '+' || e.key === '=') {
                document.getElementById('zoom-in')?.click();
                return;
            }
            if (e.key === '-') {
                document.getElementById('zoom-out')?.click();
                return;
            }
            if (e.key === '0') {
                fitRoomToView();
            }
            return;
        }

        const isZ = e.code === 'KeyZ' || e.key === 'z' || e.key === 'Z';
        if ((e.ctrlKey || e.metaKey) && isZ) {
            e.preventDefault();
            e.stopPropagation();
            cancelMultiRowTool();
            cancelCustomRowTool();
            if (e.shiftKey) {
                redo();
            } else {
                undo();
            }
            return;
        }

        const isY = e.code === 'KeyY' || e.key === 'y' || e.key === 'Y';
        if ((e.ctrlKey || e.metaKey) && isY) {
            e.preventDefault();
            e.stopPropagation();
            cancelMultiRowTool();
            cancelCustomRowTool();
            redo();
            return;
        }

        if (e.key === 'Escape') {
            cancelActivePlacementModes();
            switchSidebarTab('select');
            return;
        }

        if (e.key === 'v' || e.key === 'V') {
            switchSidebarTab('select');
            return;
        }

        if (e.key === 'r' || e.key === 'R') {
            switchSidebarTab('rows');
            return;
        }

        if (e.key === 't' && !e.ctrlKey && !e.metaKey) {
            switchSidebarTab('tables');
            return;
        }

        if (e.key === 's' || e.key === 'S') {
            if (e.ctrlKey || e.metaKey) {
                e.preventDefault();
                document.getElementById('btn-save')?.click();
            } else {
                switchSidebarTab('shapes');
            }
            return;
        }

        if (e.key === '+' || e.key === '=') {
            document.getElementById('zoom-in')?.click();
            return;
        }

        if (e.key === '-') {
            document.getElementById('zoom-out')?.click();
            return;
        }

        if (e.key === '0') {
            fitRoomToView();
        }
    };
    document.addEventListener('keydown', onKeydown, true);
}
