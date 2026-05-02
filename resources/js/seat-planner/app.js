import { initCanvas, setSelectionRefreshHandler } from './canvas.js';
import { initSidebar, switchSidebarTab } from './sidebar.js';
import { initRightPanel } from './right-panel.js';
import { setSelectHandler, rebindPlacedGroup } from './placement.js';
import { initSelection, refreshSelectionHandles, selectObject, deselectAll } from './selection.js';
import { initStageClickRouter } from './stage-clicks.js';
import { initToolbar } from './toolbar.js';
import { initShortcuts } from './shortcuts.js';
import {
    setHistoryHooks,
    recordSnapshot,
    hydrateFromInitialLayout,
    resetHistoryAfterLoad,
} from './history.js';
import { store } from './store.js';
import { readSeatPlannerConfig } from './planner-config.js';
import { markSeatPlannerPersistedBaseline, enableSeatPlannerDirtyTracking } from './toolbar-persist.js';
import { applySeatPlannerReadOnlyMode } from './read-only-mode.js';

function hideSeatPlannerLoader() {
    document.getElementById('seat-planner-loader')?.classList.add('d-none');
}

function finishSeatPlannerBoot() {
    initToolbar();
    markSeatPlannerPersistedBaseline();
    if (!store.readOnly) {
        enableSeatPlannerDirtyTracking();
    }
    initShortcuts(switchSidebarTab);
    hideSeatPlannerLoader();
    document.dispatchEvent(new CustomEvent('seat-planner-ready'));
}

document.addEventListener('DOMContentLoaded', () => {
    const plannerCfg = readSeatPlannerConfig();

    initCanvas();
    setSelectionRefreshHandler(refreshSelectionHandles);
    initSelection();
    setSelectHandler(selectObject);
    initStageClickRouter();
    initSidebar();
    initRightPanel();

    setHistoryHooks({
        beforeRestore: () => deselectAll(),
        afterRestore: () => {
            store.selectionLayer?.show();
            store.selectionLayer?.visible(true);
            store.stage?.batchDraw();
        },
        rebindAll: () => {
            store.objects.forEach((g) => rebindPlacedGroup(g));
        },
    });

    const hydrateAndFinish = () => {
        if (plannerCfg?.initialLayout) {
            hydrateFromInitialLayout(plannerCfg.initialLayout);
            resetHistoryAfterLoad();
        } else {
            recordSnapshot();
        }
        if (plannerCfg?.readOnly) {
            applySeatPlannerReadOnlyMode();
        }
        finishSeatPlannerBoot();
    };

    // Let the browser paint the shell first; large layouts + grid were blocking and looked like endless loading.
    if (plannerCfg?.initialLayout) {
        requestAnimationFrame(() => {
            requestAnimationFrame(hydrateAndFinish);
        });
    } else {
        hydrateAndFinish();
    }

    window.setTimeout(() => {
        hideSeatPlannerLoader();
    }, 15000);
});
