import { showToast } from './toast';

const INVALID_RING = ['border-red-500', 'ring-1', 'ring-red-500'];

function readCsrf() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
}

function clearFieldErrors(form) {
    form.querySelectorAll('[data-field-error]').forEach((p) => {
        p.textContent = '';
        p.classList.add('hidden');
    });
    form.querySelectorAll('input, textarea, select').forEach((el) => {
        if (el instanceof HTMLElement) {
            el.classList.remove(...INVALID_RING);
        }
    });
}

function markInvalid(input) {
    if (input instanceof HTMLElement) {
        input.classList.add(...INVALID_RING);
    }
}

function showServerErrors(form, errors) {
    if (!errors || typeof errors !== 'object') {
        return;
    }
    Object.entries(errors).forEach(([key, msgs]) => {
        const msg = Array.isArray(msgs) ? msgs[0] : String(msgs);
        const base = key.includes('.') ? key.split('.')[0] : key;
        let errEl = form.querySelector(`[data-field-error="${CSS.escape(key)}"]`);
        if (!errEl) {
            errEl = form.querySelector(`[data-field-error="${CSS.escape(base)}"]`);
        }
        if (errEl) {
            errEl.textContent = msg;
            errEl.classList.remove('hidden');
        }
        const inp =
            form.querySelector(`[name="${CSS.escape(key)}"]`) ||
            form.querySelector(`[name="${CSS.escape(base)}"]`);
        if (inp) {
            markInvalid(inp);
        }
    });
}

/**
 * @param {HTMLButtonElement | null} btn
 * @param {boolean} processing
 */
function setButtonProcessing(btn, processing) {
    if (!(btn instanceof HTMLButtonElement)) {
        return;
    }
    const label = btn.querySelector('[data-profile-submit-label]');
    const loading = btn.querySelector('[data-profile-submit-loading]');
    if (processing) {
        btn.disabled = true;
        btn.setAttribute('aria-busy', 'true');
        label?.classList.add('hidden');
        loading?.classList.remove('hidden');
    } else {
        btn.disabled = false;
        btn.removeAttribute('aria-busy');
        label?.classList.remove('hidden');
        loading?.classList.add('hidden');
    }
}

function findSubmitButton(form) {
    const explicit = form.querySelector('[data-profile-submit]');
    if (explicit instanceof HTMLButtonElement) {
        return explicit;
    }
    const submit = form.querySelector('button[type="submit"]');
    return submit instanceof HTMLButtonElement ? submit : null;
}

export function bindProfileAjaxForms() {
    document.querySelectorAll('form[data-profile-ajax]').forEach((form) => {
        if (!(form instanceof HTMLFormElement)) {
            return;
        }
        if (form.dataset.profileAjaxBound === '1') {
            return;
        }
        form.dataset.profileAjaxBound = '1';

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            clearFieldErrors(form);

            const submitBtn = findSubmitButton(form);
            const processingText =
                form.getAttribute('data-label-processing') ?? 'Processing…';
            if (submitBtn && !submitBtn.querySelector('[data-profile-submit-loading]')) {
                submitBtn.dataset.labelDefault = submitBtn.textContent?.trim() ?? '';
                submitBtn.textContent = processingText;
                submitBtn.disabled = true;
                submitBtn.setAttribute('aria-busy', 'true');
            } else {
                setButtonProcessing(submitBtn, true);
            }

            const fd = new FormData(form);
            const action = form.action;

            let navigated = false;
            try {
                const res = await fetch(action, {
                    // Laravel reads `_method` from the body; keep verb as POST.
                    method: 'POST',
                    body: fd,
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': readCsrf(),
                    },
                    credentials: 'same-origin',
                });

                const data = await res.json().catch(() => ({}));

                if (res.status === 422 && data.errors) {
                    showServerErrors(form, data.errors);
                    return;
                }

                if (!res.ok) {
                    const msg =
                        (typeof data.message === 'string' && data.message) ||
                        'Something went wrong. Please try again.';
                    showToast(msg, 'error');
                    return;
                }

                const okMsg =
                    (typeof data.message === 'string' && data.message) || 'Saved.';
                showToast(okMsg, 'success');

                if (typeof data.redirect === 'string' && data.redirect) {
                    navigated = true;
                    window.location.assign(data.redirect);
                }
            } catch {
                showToast('Network error. Please try again.', 'error');
            } finally {
                if (!navigated && submitBtn?.isConnected) {
                    if (submitBtn.dataset.labelDefault !== undefined) {
                        submitBtn.disabled = false;
                        submitBtn.removeAttribute('aria-busy');
                        submitBtn.textContent = submitBtn.dataset.labelDefault;
                    } else {
                        setButtonProcessing(submitBtn, false);
                    }
                }
            }
        });
    });
}
