import { store } from './store.js';
import { redrawRoom } from './canvas.js';
import { showToast } from './utils.js';
import { deselectAll } from './selection.js';
import { recordSnapshot } from './history.js';
import { initToolbarPersistence } from './toolbar-persist.js';
import { clampGroupToRoom } from './room-bounds.js';

function parseDim(val, min, max) {
    const n = Number(val);
    if (!Number.isFinite(n) || n < min || n > max) {
        return null;
    }
    return n;
}

function setModalOpen(modal, open) {
    if (!modal) {
        return;
    }
    modal.style.display = open ? 'flex' : 'none';
    modal.setAttribute('aria-hidden', open ? 'false' : 'true');
    if (open) {
        modal.querySelector('input,button')?.focus?.();
    }
}

function initDimensionsModal() {
    const modal = document.getElementById('modal-dimensions');
    const openBtn = document.getElementById('btn-dimensions');
    const closeBtn = document.getElementById('dim-modal-close');
    const cancelBtn = document.getElementById('dim-cancel');
    const applyBtn = document.getElementById('dim-apply');
    const wInput = document.getElementById('dim-width');
    const hInput = document.getElementById('dim-height');

    openBtn?.addEventListener('click', () => {
        if (wInput) {
            wInput.value = String(store.roomWidth);
        }
        if (hInput) {
            hInput.value = String(store.roomHeight);
        }
        setModalOpen(modal, true);
    });

    const close = () => setModalOpen(modal, false);
    closeBtn?.addEventListener('click', close);
    cancelBtn?.addEventListener('click', close);

    modal?.addEventListener('click', (e) => {
        if (e.target === modal) {
            close();
        }
    });

    applyBtn?.addEventListener('click', () => {
        const w = parseDim(wInput?.value, 10, 500);
        const h = parseDim(hInput?.value, 10, 500);
        if (w === null || h === null) {
            showToast('Enter valid dimensions between 10 and 500 feet.', 'error');
            wInput?.classList.add('is-invalid');
            hInput?.classList.add('is-invalid');
            return;
        }
        wInput?.classList.remove('is-invalid');
        hInput?.classList.remove('is-invalid');

        store.roomWidth = w;
        store.roomHeight = h;
        const label = document.getElementById('room-dimensions');
        if (label) {
            label.textContent = `${w}' × ${h}'`;
        }
        redrawRoom();
        store.objects.forEach((obj) => clampGroupToRoom(obj));
        close();
        showToast('Room dimensions updated.', 'success');
        recordSnapshot();
    });

    [wInput, hInput].forEach((el) => {
        el?.addEventListener('input', () => el.classList.remove('is-invalid'));
    });
}

function performClearAll() {
    store.objects.forEach((obj) => obj.destroy());
    store.objects = [];
    deselectAll();
    store.selectionLayer?.destroyChildren();
    store.selectionLayer?.batchDraw();
    store.mainLayer?.batchDraw();
    showToast('Canvas cleared.', 'success');
    recordSnapshot();
}

function initClearAll() {
    const modal = document.getElementById('modal-clear-all');
    const openBtn = document.getElementById('btn-clear-all');
    const closeBtn = document.getElementById('clear-all-modal-close');
    const cancelBtn = document.getElementById('clear-all-cancel');
    const confirmBtn = document.getElementById('clear-all-confirm');

    const close = () => setModalOpen(modal, false);

    openBtn?.addEventListener('click', () => {
        setModalOpen(modal, true);
        cancelBtn?.focus();
    });

    closeBtn?.addEventListener('click', close);
    cancelBtn?.addEventListener('click', close);

    modal?.addEventListener('click', (e) => {
        if (e.target === modal) {
            close();
        }
    });

    confirmBtn?.addEventListener('click', () => {
        close();
        performClearAll();
    });
}

function initExport() {
    document.getElementById('btn-export')?.addEventListener('click', () => {
        if (!store.stage) {
            showToast('Canvas is not ready.', 'error');
            return;
        }
        store.selectionLayer?.hide();
        let dataURL;
        try {
            store.mainLayer?.draw();
            dataURL = store.stage.toDataURL({
                mimeType: 'image/png',
                quality: 1,
                pixelRatio: 2,
            });
        } finally {
            store.selectionLayer?.show();
            store.selectionLayer?.visible(true);
            store.selectionLayer?.batchDraw();
            store.stage?.batchDraw();
        }

        if (!dataURL) {
            showToast('Export failed.', 'error');
            return;
        }

        const link = document.createElement('a');
        link.download = 'floor-plan.png';
        link.href = dataURL;
        link.click();
        showToast('PNG export started.', 'success');
    });
}

export function initToolbar() {
    initDimensionsModal();
    initClearAll();
    initToolbarPersistence();
    initExport();
}
