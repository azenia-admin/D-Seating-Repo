/**
 * Toolbar (v2) — dimensions modal, clear-all, save, autosave, publish.
 * Replaces the Konva-era toolbar.js + toolbar-persist.js for the v2 engine.
 */

import { store } from './store.js';
import { render, fitToViewport } from './canvas-v2.js';
import { showToast } from './utils.js';
import { serializeLayoutV2 } from './layout-snapshot-v2.js';
import { readSeatPlannerConfig, getCsrfToken } from './planner-config.js';

const AUTOSAVE_DELAY_MS = 45_000;

let autosaveTimer  = null;
let lastSavedJson  = null;
let onItemsChangeCb = () => {};

// ─── helpers ──────────────────────────────────────────────────────────────────

function parseDim(val) {
    const n = Number(val);
    return Number.isFinite(n) && n >= 10 && n <= 500 ? n : null;
}

function setModalOpen(modal, open) {
    if (!modal) return;
    modal.style.display = open ? 'flex' : 'none';
    modal.setAttribute('aria-hidden', open ? 'false' : 'true');
    if (open) modal.querySelector('input,button')?.focus?.();
}

// ─── dimensions modal ─────────────────────────────────────────────────────────

function initDimensions() {
    const modal    = document.getElementById('modal-dimensions');
    const openBtn  = document.getElementById('btn-dimensions');
    const closeBtn = document.getElementById('dim-modal-close');
    const cancelBtn = document.getElementById('dim-cancel');
    const applyBtn  = document.getElementById('dim-apply');
    const wInput   = document.getElementById('dim-width');
    const hInput   = document.getElementById('dim-height');

    openBtn?.addEventListener('click', () => {
        if (wInput) wInput.value = String(store.roomWidth);
        if (hInput) hInput.value = String(store.roomHeight);
        setModalOpen(modal, true);
    });

    const close = () => setModalOpen(modal, false);
    closeBtn?.addEventListener('click', close);
    cancelBtn?.addEventListener('click', close);
    modal?.addEventListener('click', e => { if (e.target === modal) close(); });

    applyBtn?.addEventListener('click', () => {
        const w = parseDim(wInput?.value);
        const h = parseDim(hInput?.value);
        if (!w || !h) {
            showToast('Enter dimensions between 10 and 500 feet.', 'error');
            wInput?.classList.add('is-invalid');
            hInput?.classList.add('is-invalid');
            return;
        }
        wInput?.classList.remove('is-invalid');
        hInput?.classList.remove('is-invalid');

        store.roomWidth  = w;
        store.roomHeight = h;
        const label = document.getElementById('room-dimensions');
        if (label) label.textContent = `${w}' × ${h}'`;

        fitToViewport();
        render();
        onItemsChangeCb();
        close();
        showToast('Room dimensions updated.', 'success');
    });

    [wInput, hInput].forEach(el => el?.addEventListener('input', () => el.classList.remove('is-invalid')));
}

// ─── clear-all modal ──────────────────────────────────────────────────────────

function initClearAll() {
    const modal      = document.getElementById('modal-clear-all');
    const openBtn    = document.getElementById('btn-clear-all');
    const closeBtn   = document.getElementById('clear-all-modal-close');
    const cancelBtn  = document.getElementById('clear-all-cancel');
    const confirmBtn = document.getElementById('clear-all-confirm');

    const close = () => setModalOpen(modal, false);

    openBtn?.addEventListener('click', () => { setModalOpen(modal, true); cancelBtn?.focus(); });
    closeBtn?.addEventListener('click', close);
    cancelBtn?.addEventListener('click', close);
    modal?.addEventListener('click', e => { if (e.target === modal) close(); });

    confirmBtn?.addEventListener('click', () => {
        close();
        store.items            = [];
        store.selectedIds      = [];
        store.selectedGroupId  = null;
        store.selectedGroupIds = [];
        store.dirty            = true;
        render();
        document.dispatchEvent(new CustomEvent('sp:selection-changed', { detail: null }));
        onItemsChangeCb();
        showToast('Canvas cleared.', 'success');
    });
}

// ─── capacity banner sync ─────────────────────────────────────────────────────

function syncCapacityBanner(cfg) {
    const banner     = document.getElementById('seat-capacity-banner');
    const textEl     = document.getElementById('seat-capacity-banner-text');
    const publishBtn = document.getElementById('btn-publish-map');
    const cap        = cfg?.eventCapacity;
    const chairs     = store.items.filter(i => i.type === 'chair').length;

    if (!banner || !textEl) {
        if (publishBtn) publishBtn.disabled = false;
        return;
    }

    const hasSavedCap = cap !== null && cap !== undefined && Number.isFinite(Number(cap)) && Number(cap) >= 1;
    if (chairs < 1) {
        textEl.textContent =
            'Add at least one seat. Publishing sets overall event capacity to the number of seats on the map.';
        textEl.className = 'text-warning';
    } else if (hasSavedCap && Number(cap) !== chairs) {
        textEl.textContent = `Seats on map: ${chairs}. Saved capacity is ${Number(cap)} — publishing updates capacity to ${chairs}.`;
        textEl.className = 'text-success';
    } else {
        textEl.textContent = `Seats on map: ${chairs}. Publishing sets overall capacity to this count.`;
        textEl.className = 'text-success';
    }

    const unassignedTicketType = store.items
        .filter(i => (i.type === 'row' || i.type === 'table') && !i.ticket_type && !i.category).length;
    const blocked = store.readOnly || chairs < 1 || unassignedTicketType > 0;

    if (publishBtn) {
        publishBtn.disabled = blocked;
        publishBtn.title = blocked && chairs < 1 ? 'Add at least one seat before publishing.' : '';
    }
}

// ─── network helpers ──────────────────────────────────────────────────────────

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
    if (!res.ok) throw new Error(data.message || `Save failed (${res.status})`);
    return data;
}

// ─── save ─────────────────────────────────────────────────────────────────────

async function doSave(silent = false, btn = null) {
    if (store.readOnly) return false;
    const cfg = readSeatPlannerConfig();

    if (!cfg?.saveUrl) {
        if (!silent) showToast('Demo mode — no save URL configured.', 'info');
        return false;
    }

    const raw = serializeLayoutV2(store);
    if (!raw) { if (!silent) showToast('Could not serialize layout.', 'error'); return false; }

    if (btn) { btn.disabled = true; btn.dataset.wasText ??= btn.textContent; btn.textContent = 'Saving…'; }
    try {
        await postJson(cfg.saveUrl, { layout: JSON.parse(raw) });
        lastSavedJson = raw;
        store.dirty   = false;
        if (!silent) showToast('Layout saved.', 'success');
        syncCapacityBanner(cfg);
        return true;
    } catch (e) {
        showToast(e instanceof Error ? e.message : 'Save failed.', 'error');
        return false;
    } finally {
        if (btn) { btn.disabled = false; btn.textContent = btn.dataset.wasText ?? 'Save'; }
    }
}

function scheduleAutosave() {
    if (store.readOnly || !readSeatPlannerConfig()?.saveUrl) return;
    clearTimeout(autosaveTimer);
    autosaveTimer = setTimeout(async () => {
        const cur = serializeLayoutV2(store);
        if (cur && cur !== lastSavedJson) await doSave(true);
    }, AUTOSAVE_DELAY_MS);
}

// ─── init ─────────────────────────────────────────────────────────────────────

export function initToolbarV2({ onItemsChange } = {}) {
    onItemsChangeCb = onItemsChange || onItemsChangeCb;
    const cfg = readSeatPlannerConfig();

    initDimensions();
    initClearAll();

    // Save button
    const saveBtn = document.getElementById('btn-save');
    if (saveBtn) {
        saveBtn.dataset.wasText = saveBtn.textContent;
        saveBtn.addEventListener('click', () => {
            clearTimeout(autosaveTimer);
            doSave(false, saveBtn);
        });
    }

    // Autosave on any layout change
    document.addEventListener('seat-planner-layout-changed', () => {
        scheduleAutosave();
        syncCapacityBanner(cfg);
    });

    // Warn about unsaved changes on page leave
    window.addEventListener('beforeunload', e => {
        if (store.readOnly || !cfg?.saveUrl) return;
        const cur = serializeLayoutV2(store);
        if (cur && cur !== lastSavedJson) { e.preventDefault(); e.returnValue = ''; }
    });

    // Publish button
    document.getElementById('btn-publish-map')?.addEventListener('click', async () => {
        if (!cfg?.publishUrl) return;

        const unassignedTicketType = store.items
            .filter(i => (i.type === 'row' || i.type === 'table') && !i.ticket_type && !i.category).length;
        if (unassignedTicketType > 0) {
            showToast('Assign a ticket type to every row and table before publishing.', 'error');
            return;
        }
        if (!window.confirm('Publish this seat map for ticket buyers?')) return;

        const btn = document.getElementById('btn-publish-map');
        if (btn) { btn.disabled = true; btn.textContent = 'Publishing…'; }
        try {
            const res = await fetch(cfg.publishUrl, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok) throw new Error(data.message || `Publish failed (${res.status})`);
            showToast(data.message || 'Seat map published.', 'success');
            store.readOnly = true;
        } catch (e) {
            showToast(e instanceof Error ? e.message : 'Publish failed.', 'error');
        } finally {
            if (btn) { btn.disabled = false; btn.textContent = 'Publish'; }
        }
    });

    // Set baseline once the app is ready
    document.addEventListener('seat-planner-ready', () => {
        lastSavedJson = serializeLayoutV2(store);
        syncCapacityBanner(cfg);
    });
}
