const STACK_ID = 'admin-toast-stack';
const AUTO_HIDE_MS = 4000;
const HIDE_TRANSITION_MS = 320;

const VALID_TYPES = new Set(['success', 'error', 'warning', 'info']);

function normalizeType(type) {
    const t = String(type || 'success').toLowerCase();
    return VALID_TYPES.has(t) ? t : 'success';
}

function iconForType(type) {
    if (type === 'error' || type === 'warning') {
        return '!';
    }
    if (type === 'info') {
        return 'i';
    }
    return '✓';
}

/**
 * Ensures the global toast container exists (e.g. seat planner / public pages without the Blade partial).
 * @returns {HTMLElement | null}
 */
export function ensureToastStack() {
    let stack = document.getElementById(STACK_ID);
    if (stack) {
        return stack;
    }
    stack = document.createElement('div');
    stack.id = STACK_ID;
    stack.setAttribute('aria-live', 'polite');
    stack.setAttribute('aria-atomic', 'true');
    document.body.appendChild(stack);
    return stack;
}

/**
 * @param {string} message
 * @param {'success'|'error'|'warning'|'info'} [type]
 */
export function showToast(message, type = 'success') {
    const stack = ensureToastStack();
    if (!stack || !message) {
        return;
    }

    const t = normalizeType(type);

    const toast = document.createElement('div');
    toast.className = 'toast';
    toast.setAttribute('role', 'status');
    toast.dataset.type = t;

    const icon = document.createElement('div');
    icon.className = 'toast-icon';
    icon.textContent = iconForType(t);

    const text = document.createElement('div');
    text.className = 'toast-message';
    text.textContent = message;

    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'toast-close';
    close.setAttribute('aria-label', 'Close notification');
    close.textContent = '\u00D7';
    close.addEventListener('click', () => {
        toast.classList.add('toast-hide');
        window.setTimeout(() => toast.remove(), HIDE_TRANSITION_MS);
    });

    toast.appendChild(icon);
    toast.appendChild(text);
    toast.appendChild(close);
    stack.appendChild(toast);

    window.setTimeout(() => {
        toast.classList.add('toast-hide');
        window.setTimeout(() => toast.remove(), HIDE_TRANSITION_MS);
    }, AUTO_HIDE_MS);
}

/**
 * @param {'success'|'error'|'warning'|'info'} type
 * @param {string} message
 */
export function showAdminToast(type, message) {
    showToast(message, type);
}

export function readBodyFlashToasts() {
    const body = document.body;
    const success = body?.dataset?.adminToastSuccess;
    const error = body?.dataset?.adminToastError;
    const warning = body?.dataset?.adminToastWarning;
    if (success) {
        showToast(success, 'success');
    }
    if (error) {
        showToast(error, 'error');
    }
    if (warning) {
        showToast(warning, 'warning');
    }
}
