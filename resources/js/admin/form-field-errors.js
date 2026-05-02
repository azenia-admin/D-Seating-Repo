/**
 * Shared helpers for admin forms: inline errors below inputs marked with [data-admin-field].
 */

const validBorder = ['border-slate-300', 'focus:border-app-focus', 'focus:ring-app-focus'];
const errorBorder = ['border-red-500', 'focus:border-red-500', 'focus:ring-red-200'];

export function clearAdminFieldError(form, fieldName) {
    const wrap = form.querySelector(`[data-admin-field="${fieldName}"]`);
    if (!wrap) {
        return;
    }
    const input = wrap.querySelector(`[name="${fieldName}"]`);
    const err = wrap.querySelector(`#${fieldName}-error`);
    if (input) {
        input.classList.remove(...errorBorder);
        input.classList.add(...validBorder);
        input.setAttribute('aria-invalid', 'false');
    }
    if (err) {
        err.textContent = '';
        err.classList.add('hidden');
    }
}

export function setAdminFieldError(form, fieldName, message) {
    const wrap = form.querySelector(`[data-admin-field="${fieldName}"]`);
    if (!wrap) {
        return;
    }
    const input = wrap.querySelector(`[name="${fieldName}"]`);
    const err = wrap.querySelector(`#${fieldName}-error`);
    if (input) {
        input.classList.remove(...validBorder);
        input.classList.add(...errorBorder);
        input.setAttribute('aria-invalid', 'true');
    }
    if (err) {
        err.textContent = message;
        err.classList.remove('hidden');
    }
}

export function clearAllAdminFieldErrors(form) {
    form.querySelectorAll('[data-admin-field]').forEach((wrap) => {
        const name = wrap.getAttribute('data-admin-field');
        if (name) {
            clearAdminFieldError(form, name);
        }
    });
}

/**
 * @param {Record<string, string | string[]>} errors
 */
export function applyAdminFieldErrorsFromServer(form, errors) {
    Object.entries(errors).forEach(([name, messages]) => {
        const text = Array.isArray(messages) ? messages[0] : String(messages);
        setAdminFieldError(form, name, text);
    });
}

export function isValidEmailFormat(value) {
    const t = value.trim();
    if (!t) {
        return false;
    }
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(t);
}
