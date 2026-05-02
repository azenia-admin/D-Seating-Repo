import { store } from './store.js';
import { syncZoomUiFromMainLayer } from './canvas.js';
import { serializePlannerLayout, applyPlannerLayout } from './layout-snapshot.js';
import { notifySeatPlannerLayoutDirty } from './layout-dirty.js';
import { showToast } from './utils.js';

const MAX_STATES = 50;

let states = [];
let index = -1;
let restoring = false;
let debounceTimer = null;
let suppressSnapshotsUntil = 0;
let pauseSnapshotsUntilUserInput = false;
let hardLock = false;

let resumeListenersInstalled = false;
function installResumeListenersOnce() {
    if (resumeListenersInstalled) {
        return;
    }
    resumeListenersInstalled = true;
    if (typeof document === 'undefined') {
        return;
    }
    const resume = () => {
        pauseSnapshotsUntilUserInput = false;
        suppressSnapshotsUntil = 0;
        hardLock = false;
    };
    document.addEventListener('pointerdown', resume, true);
    document.addEventListener('mousedown', resume, true);
    document.addEventListener('touchstart', resume, true);
    document.addEventListener('keydown', resume, true);
}

const hooks = {
    beforeRestore: null,
    afterRestore: null,
    rebindAll: null,
};

/**
 * @param {{ beforeRestore?: () => void, afterRestore?: () => void, rebindAll?: () => void }} h
 */
export function setHistoryHooks(h) {
    Object.assign(hooks, h);
}

function serializeState() {
    return serializePlannerLayout(store);
}

export function recordSnapshotIfChanged() {
    installResumeListenersOnce();
    if (restoring || pauseSnapshotsUntilUserInput || hardLock) {
        return;
    }
    if (!store.mainLayer) {
        return;
    }
    if (suppressSnapshotsUntil && Date.now() < suppressSnapshotsUntil) {
        return;
    }
    const snap = serializeState();
    if (snap === null) {
        return;
    }
    if (index >= 0 && states[index] === snap) {
        return;
    }
    recordSnapshot();
}

function applySnapshotData(jsonStr) {
    if (!store.mainLayer) {
        return;
    }
    restoring = true;
    try {
        applyPlannerLayout(store, jsonStr, hooks);
    } finally {
        restoring = false;
    }
}

/**
 * @param {object | null | undefined} layoutObj
 */
export function hydrateFromInitialLayout(layoutObj) {
    if (!layoutObj || typeof layoutObj !== 'object') {
        return;
    }
    try {
        applySnapshotData(JSON.stringify(layoutObj));
    } catch (e) {
        console.error('Seat planner: initial layout invalid', e);
    }
}

export function resetHistoryAfterLoad() {
    states = [];
    index = -1;
    recordSnapshot();
}

export function recordSnapshot() {
    installResumeListenersOnce();
    if (restoring || pauseSnapshotsUntilUserInput || hardLock) {
        return;
    }
    if (!store.mainLayer) {
        return;
    }
    if (suppressSnapshotsUntil && Date.now() < suppressSnapshotsUntil) {
        return;
    }
    const snap = serializeState();
    if (snap === null) {
        return;
    }
    states = states.slice(0, index + 1);
    states.push(snap);
    index = states.length - 1;
    while (states.length > MAX_STATES) {
        states.shift();
        index--;
    }
    notifySeatPlannerLayoutDirty();
}

/** Batches rapid right-panel edits into one undo step. */
export function recordSnapshotDebounced(ms = 400) {
    installResumeListenersOnce();
    if (restoring || pauseSnapshotsUntilUserInput || hardLock) {
        return;
    }
    if (!store.mainLayer) {
        return;
    }
    if (suppressSnapshotsUntil && Date.now() < suppressSnapshotsUntil) {
        return;
    }
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => {
        debounceTimer = null;
        recordSnapshot();
    }, ms);
}

function clearDebouncedSnapshotTimer() {
    if (debounceTimer !== null) {
        clearTimeout(debounceTimer);
        debounceTimer = null;
    }
}

export function undo() {
    if (restoring) {
        return;
    }
    if (index <= 0) {
        showToast('Nothing to undo.', 'error');
        return;
    }
    clearDebouncedSnapshotTimer();
    try {
        applySnapshotData(states[index - 1]);
        index -= 1;
        hardLock = true;
        pauseSnapshotsUntilUserInput = true;
        suppressSnapshotsUntil = Date.now() + 250;
    } catch (e) {
        console.error('Seat planner: undo failed', e);
        showToast('Could not undo. Try refreshing the page if the canvas looks wrong.', 'error');
    }
}

export function redo() {
    if (restoring) {
        return;
    }
    if (index >= states.length - 1) {
        showToast('Nothing to redo.', 'error');
        return;
    }
    clearDebouncedSnapshotTimer();
    try {
        applySnapshotData(states[index + 1]);
        index += 1;
        hardLock = true;
        pauseSnapshotsUntilUserInput = true;
        suppressSnapshotsUntil = Date.now() + 250;
    } catch (e) {
        console.error('Seat planner: redo failed', e);
        showToast('Could not redo.', 'error');
    }
}
