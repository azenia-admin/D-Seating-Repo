import { store } from './store.js';
import { serializePlannerLayout } from './layout-snapshot.js';
import { showToast } from './utils.js';
import { recordSnapshot } from './history.js';
import { getCsrfToken, readSeatPlannerConfig } from './planner-config.js';
import { enableSeatPlannerLayoutDirtyNotifications } from './layout-dirty.js';
import { applySeatPlannerReadOnlyMode } from './read-only-mode.js';

/**
 * @returns {number} Row/table groups missing a ticket type UUID.
 */
function countUnassignedTicketTypeGroups() {
    const ml = store.mainLayer;
    if (!ml) {
        return 0;
    }
    let n = 0;
    for (const node of ml.getChildren()) {
        const objectType = node.getAttr?.('objectType');
        if (objectType !== 'row' && objectType !== 'table') {
            continue;
        }
        const tt = node.getAttr?.('ticket_type');
        const legacy = node.getAttr?.('category');
        const has =
            (typeof tt === 'string' && tt.trim().length === 36) ||
            (typeof legacy === 'string' && legacy.trim().length === 36);
        if (!has) {
            n += 1;
        }
    }
    return n;
}

/**
 * @param {object | null} layout
 * @returns {number}
 */
function countDrawnSeatsFromLayoutObj(layout) {
    if (!layout || !Array.isArray(layout.children)) {
        return 0;
    }
    let n = 0;
    for (const group of layout.children) {
        const attrs = group?.attrs || {};
        const ot = attrs.objectType;
        if (ot !== 'row' && ot !== 'table') {
            continue;
        }
        const ch = Array.isArray(group.children) ? group.children : [];
        if (ot === 'row') {
            const units = ch.filter((c) => (c?.attrs?.name || c?.name) === 'seat-unit');
            n += units.length;
        } else {
            let chairsGroup = ch.find((c) => (c?.attrs?.name || c?.name) === 'table-chairs');
            const chairs = chairsGroup && Array.isArray(chairsGroup.children) ? chairsGroup.children : ch;
            for (const chair of chairs) {
                if (chair && typeof chair === 'object') {
                    n += 1;
                }
            }
        }
    }
    return n;
}

/**
 * Sellable seats in serialized layout (Konva children and/or React planner `reactFurniture` chairs).
 * @param {object | null} layout
 * @returns {number}
 */
function countSellableSeatsFromLayoutObj(layout) {
    if (!layout) {
        return 0;
    }
    if (Array.isArray(layout.reactFurniture) && layout.reactFurniture.length > 0) {
        return layout.reactFurniture.filter((i) => i && i.type === 'chair').length;
    }
    return countDrawnSeatsFromLayoutObj(layout);
}

/**
 * @param {any} cfg
 */
function syncCapacityBannerAndPublishButton(cfg) {
    const banner = document.getElementById('seat-capacity-banner');
    const textEl = document.getElementById('seat-capacity-banner-text');
    const publishBtn = document.getElementById('btn-publish-map');
    const effectiveCfg = readSeatPlannerConfig() || cfg || {};
    const cap = effectiveCfg?.eventCapacity;

    if (!banner || !textEl) {
        if (publishBtn) {
            publishBtn.disabled = false;
        }
        return;
    }

    const raw = serializePlannerLayout(store);
    let drawn = typeof effectiveCfg.initialSeatCount === 'number' ? effectiveCfg.initialSeatCount : 0;
    if (raw) {
        try {
            drawn = countSellableSeatsFromLayoutObj(JSON.parse(raw));
        } catch {
            drawn = 0;
        }
    }

    const hasSavedCap = cap !== null && cap !== undefined && Number.isFinite(Number(cap)) && Number(cap) >= 1;
    let msg;
    let tone = 'text-warning';
    if (drawn < 1) {
        msg = 'Add at least one seat to the map before publishing. Overall capacity will match the seat count when you publish.';
        tone = 'text-warning';
    } else if (hasSavedCap && Number(cap) !== drawn) {
        msg = `Seats on map: ${drawn}. Saved capacity is ${Number(cap)} — publishing updates capacity to ${drawn}.`;
        tone = 'text-success';
    } else {
        msg = `Seats on map: ${drawn}. Publishing sets overall capacity to this count.`;
        tone = 'text-success';
    }
    textEl.textContent = msg;
    textEl.className = tone;

    const blocked = store.readOnly || drawn < 1 || countUnassignedTicketTypeGroups() > 0;
    if (publishBtn) {
        publishBtn.disabled = blocked;
        publishBtn.title = blocked && drawn < 1 ? 'Add at least one seat before publishing.' : '';
    }
}

const AUTOSAVE_DEBOUNCE_MS = 45_000;

function firstValidationMessage(data) {
    if (!data?.errors || typeof data.errors !== 'object') {
        return null;
    }
    for (const msgs of Object.values(data.errors)) {
        if (Array.isArray(msgs) && msgs[0]) {
            return String(msgs[0]);
        }
    }
    return null;
}

function setButtonLoading(btn, loading) {
    if (!btn) {
        return;
    }
    btn.disabled = loading;
    btn.dataset.wasText ??= btn.textContent ?? '';
    if (loading) {
        btn.textContent = 'Saving…';
    } else {
        btn.textContent = btn.dataset.wasText ?? 'Save';
    }
}

function setPublishLoading(btn, loading) {
    if (!btn) {
        return;
    }
    btn.disabled = loading;
    btn.dataset.wasText ??= btn.textContent ?? '';
    btn.textContent = loading ? 'Publishing…' : (btn.dataset.wasText ?? 'Publish');
}

async function postJson(url, body) {
    const res = await fetch(url, {
        method: 'PUT',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-TOKEN': getCsrfToken(),
            'X-Requested-With': 'XMLHttpRequest',
        },
        credentials: 'same-origin',
        body: JSON.stringify(body),
    });
    const data = await res.json().catch(() => ({}));
    if (!res.ok) {
        const fromFields = firstValidationMessage(data);
        const msg = fromFields || data.message || `Save failed (${res.status})`;
        throw new Error(typeof msg === 'string' ? msg : 'Save failed');
    }
    return data;
}

async function postPublish(url) {
    const res = await fetch(url, {
        method: 'POST',
        headers: {
            Accept: 'application/json',
            'X-CSRF-TOKEN': getCsrfToken(),
            'X-Requested-With': 'XMLHttpRequest',
        },
        credentials: 'same-origin',
    });
    const data = await res.json().catch(() => ({}));
    if (!res.ok) {
        throw new Error(data.message || `Publish failed (${res.status})`);
    }
    return data;
}

/** @type {string | null} */
let lastPersistedLayoutJson = null;
let autosaveTimer = null;
let autosaveInFlight = false;

export function markSeatPlannerPersistedBaseline() {
    const raw = serializePlannerLayout(store);
    lastPersistedLayoutJson = raw;
}

export function enableSeatPlannerDirtyTracking() {
    enableSeatPlannerLayoutDirtyNotifications();
}

function clearAutosaveTimer() {
    if (autosaveTimer !== null) {
        window.clearTimeout(autosaveTimer);
        autosaveTimer = null;
    }
}

/**
 * @param {{ silent?: boolean, saveBtn?: HTMLButtonElement | null }} opts
 */
async function persistLayoutToServer(opts = {}) {
    const { silent = false, saveBtn = null } = opts;
    if (store.readOnly) {
        return false;
    }
    const cfg = readSeatPlannerConfig();
    const raw = serializePlannerLayout(store);
    if (!raw) {
        if (!silent) {
            showToast('Canvas is not ready.', 'error');
        }
        return false;
    }

    if (!cfg?.saveUrl) {
        if (!silent) {
            // eslint-disable-next-line no-console
            console.log('Floor plan data:', raw);
            showToast('Demo mode: open Seat map from your event dashboard to save to the server.', 'info');
        }
        return false;
    }

    let layout;
    try {
        layout = JSON.parse(raw);
    } catch {
        if (!silent) {
            showToast('Could not serialize layout.', 'error');
        }
        return false;
    }

    if (saveBtn) {
        setButtonLoading(saveBtn, true);
    }
    try {
        await postJson(cfg.saveUrl, { layout });
        lastPersistedLayoutJson = raw;
        recordSnapshot();
        if (!silent) {
            showToast('Layout saved.', 'success');
        }
        syncCapacityBannerAndPublishButton(cfg);
        return true;
    } catch (e) {
        showToast(e instanceof Error ? e.message : 'Save failed.', 'error');
        return false;
    } finally {
        if (saveBtn) {
            setButtonLoading(saveBtn, false);
        }
    }
}

function scheduleAutosave() {
    if (store.readOnly) {
        return;
    }
    const cfg = readSeatPlannerConfig();
    if (!cfg?.saveUrl) {
        return;
    }
    clearAutosaveTimer();
    autosaveTimer = window.setTimeout(async () => {
        autosaveTimer = null;
        if (autosaveInFlight) {
            return;
        }
        const current = serializePlannerLayout(store);
        if (current === null || current === lastPersistedLayoutJson) {
            return;
        }
        autosaveInFlight = true;
        try {
            await persistLayoutToServer({ silent: true });
        } finally {
            autosaveInFlight = false;
        }
    }, AUTOSAVE_DEBOUNCE_MS);
}

function onBeforeUnload(e) {
    if (store.readOnly) {
        return;
    }
    const cfg = readSeatPlannerConfig();
    if (!cfg?.saveUrl) {
        return;
    }
    const current = serializePlannerLayout(store);
    if (current === null || lastPersistedLayoutJson === null) {
        return;
    }
    if (current !== lastPersistedLayoutJson) {
        e.preventDefault();
        e.returnValue = '';
    }
}

export function initToolbarPersistence() {
    const cfg = readSeatPlannerConfig();
    const saveBtn = document.getElementById('btn-save');

    document.addEventListener('seat-planner-layout-changed', () => {
        scheduleAutosave();
        syncCapacityBannerAndPublishButton(cfg);
    });
    window.addEventListener('beforeunload', onBeforeUnload);

    saveBtn?.addEventListener('click', async () => {
        clearAutosaveTimer();
        await persistLayoutToServer({ silent: false, saveBtn });
    });

    const publishBtn = document.getElementById('btn-publish-map');
    publishBtn?.addEventListener('click', async () => {
        if (!cfg?.publishUrl) {
            return;
        }

        if (countUnassignedTicketTypeGroups() > 0) {
            showToast(
                'Assign a ticket type to every row and table in the right panel before publishing.',
                'error',
            );
            return;
        }

        if (!window.confirm('Publish this map for ticket buyers? Unpublished drafts stay private until you save.')) {
            return;
        }
        setPublishLoading(publishBtn, true);
        try {
            const data = await postPublish(cfg.publishUrl);
            showToast(data.message || 'Seat map published for buyers.', 'success');
            if (data.warning) {
                showToast(data.warning, 'info');
            }
            applySeatPlannerReadOnlyMode();
        } catch (e) {
            showToast(e instanceof Error ? e.message : 'Publish failed.', 'error');
        } finally {
            setPublishLoading(publishBtn, false);
        }
    });

    document.addEventListener('seat-planner-ready', () => {
        syncCapacityBannerAndPublishButton(cfg);
    });
}
