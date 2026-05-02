import { showToast } from './toast';

/** @type {{ url: string, confirmLabel: string } | null} */
let pending = null;

function readCsrf() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
}

function getToast() {
    return typeof window.showToast === 'function' ? window.showToast : showToast;
}

function getModalEls() {
    const root = document.getElementById('organizer-delete-modal');
    const openSignal = document.getElementById('organizer-delete-modal-open-signal');
    const title = document.getElementById('organizer-delete-modal-title');
    const message = document.getElementById('organizer-delete-modal-message');
    const cancel = document.getElementById('organizer-delete-modal-cancel');
    const confirm = document.getElementById('organizer-delete-modal-confirm');
    return { root, openSignal, title, message, cancel, confirm };
}

function openModal() {
    const { root, confirm } = getModalEls();
    if (!root || !pending) return;
    root.removeAttribute('hidden');
    root.classList.add('org-del-modal--open');
    root.setAttribute('aria-hidden', 'false');
    document.body.classList.add('org-del-modal-open');
    if (confirm instanceof HTMLButtonElement) {
        window.requestAnimationFrame(() => confirm.focus());
    }
}

function closeModal() {
    const { root } = getModalEls();
    if (!root) return;
    root.classList.remove('org-del-modal--open');
    root.setAttribute('hidden', '');
    root.setAttribute('aria-hidden', 'true');
    document.body.classList.remove('org-del-modal-open');
    pending = null;
}

function init() {
    const { root, openSignal, title, message, cancel, confirm } = getModalEls();
    if (!root || !openSignal || !title || !message || !cancel || !confirm) {
        return;
    }

    const defaultConfirmLabel =
        confirm instanceof HTMLButtonElement ? confirm.textContent.trim() || 'Delete' : 'Delete';

    document.addEventListener('click', (e) => {
        const t = e.target;
        const btn =
            t instanceof Element ? t.closest('[data-organizer-delete]') : null;
        if (!(btn instanceof HTMLElement)) return;
        e.preventDefault();
        let url = btn.getAttribute('data-delete-url');
        if (!url) return;
        const id = btn.getAttribute('data-delete-id') || '';
        // Defensive: if the URL is missing the record id (common when templates drift),
        // append the id for typical REST collection paths.
        if (id && !url.includes(id) && /\/(sessions|speakers)$/.test(url)) {
            url = `${url.replace(/\/+$/, '')}/${encodeURIComponent(id)}`;
        }

        const itemTitle = btn.getAttribute('data-delete-title') || 'Confirm deletion';
        const itemMessage =
            btn.getAttribute('data-delete-message') ||
            'This action cannot be undone.';
        const confirmLabel = btn.getAttribute('data-delete-confirm-label') || defaultConfirmLabel;

        pending = { url, confirmLabel };
        title.textContent = itemTitle;
        message.textContent = itemMessage;
        if (confirm instanceof HTMLButtonElement) {
            confirm.textContent = confirmLabel;
        }

        openSignal.click();
    });

    openSignal.addEventListener('click', () => {
        openModal();
    });

    cancel.addEventListener('click', () => {
        if (cancel instanceof HTMLButtonElement && cancel.disabled) return;
        closeModal();
    });

    root.querySelector('[data-org-del-backdrop]')?.addEventListener('click', () => {
        if (cancel instanceof HTMLButtonElement && cancel.disabled) return;
        closeModal();
    });

    confirm.addEventListener('click', () => {
        if (!(confirm instanceof HTMLButtonElement) || confirm.disabled || !pending?.url) return;

        const url = pending.url;
        const labelToRestore = pending.confirmLabel;
        const toast = getToast();

        cancel.disabled = true;
        confirm.disabled = true;
        confirm.textContent = 'Deleting…';

        void (async () => {
            try {
                const res = await fetch(url, {
                    method: 'DELETE',
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': readCsrf(),
                    },
                    credentials: 'same-origin',
                });

                let data = {};
                try {
                    data = await res.json();
                } catch {
                    data = {};
                }

                if (res.status === 419) {
                    toast('Your session has expired. Refresh the page and try again.', 'error');
                    return;
                }

                if (!res.ok) {
                    const msg =
                        (typeof data.message === 'string' && data.message) ||
                        (typeof data.error === 'string' && data.error) ||
                        (res.status === 403
                            ? 'You are not allowed to perform this action.'
                            : null) ||
                        'Something went wrong. Please try again.';
                    toast(msg, 'error');
                    return;
                }

                if (data.success === false) {
                    toast(
                        (typeof data.message === 'string' && data.message) ||
                            'Could not complete this action.',
                        'error',
                    );
                    return;
                }

                toast(
                    (typeof data.message === 'string' && data.message) || 'Deleted successfully.',
                    'success',
                );
                if (typeof data.redirect === 'string' && data.redirect) {
                    window.location.assign(data.redirect);
                } else {
                    window.location.reload();
                }
            } catch {
                toast('Network error. Check your connection and try again.', 'error');
            } finally {
                if (cancel instanceof HTMLButtonElement) cancel.disabled = false;
                if (confirm instanceof HTMLButtonElement) {
                    confirm.disabled = false;
                    confirm.textContent = labelToRestore;
                }
                closeModal();
            }
        })();
    });

    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape') return;
        if (!root.classList.contains('org-del-modal--open')) return;
        if (cancel instanceof HTMLButtonElement && cancel.disabled) return;
        closeModal();
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}
