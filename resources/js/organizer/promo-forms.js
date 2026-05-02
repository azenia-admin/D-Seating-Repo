import { showToast } from '../toast';

const INVALID_RING = ['border-red-500', 'ring-1', 'ring-red-500'];

function readCsrf() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
}

function clearFieldErrors(form) {
    form.querySelectorAll('[data-field-error]').forEach((p) => {
        p.textContent = '';
        p.classList.add('hidden');
    });
    form.querySelectorAll('[data-promo-input]').forEach((el) => {
        el.classList.remove(...INVALID_RING);
    });
    const summary = form.querySelector('[data-promo-error-summary]');
    const list = form.querySelector('[data-promo-error-summary-list]');
    if (summary instanceof HTMLElement) {
        summary.classList.add('hidden');
    }
    if (list instanceof HTMLElement) {
        list.innerHTML = '';
    }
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
    const summary = form.querySelector('[data-promo-error-summary]');
    const list = form.querySelector('[data-promo-error-summary-list]');
    const items = [];
    Object.entries(errors).forEach(([key, msgs]) => {
        const msg = Array.isArray(msgs) ? msgs[0] : String(msgs);
        items.push(msg);
        const base = key.includes('.') ? key.split('.')[0] : key;
        let errEl = form.querySelector(`[data-field-error="${CSS.escape(key)}"]`);
        if (!errEl) {
            errEl = form.querySelector(`[data-field-error="${CSS.escape(base)}"]`);
        }
        if (errEl) {
            errEl.textContent = msg;
            errEl.classList.remove('hidden');
        }
        let inp =
            form.querySelector(`[name="${CSS.escape(key)}"]`) ||
            form.querySelector(`[name="${CSS.escape(base)}"]`) ||
            form.querySelector(`[name="${CSS.escape(base)}[]"]`);
        if (!inp && base === 'applicable_ticket_type_ids') {
            const cb = form.querySelector('[name="applicable_ticket_type_ids[]"]');
            inp = cb?.closest('[data-fsel]')?.querySelector('[data-fsel-trigger]') ?? cb;
        }
        if (!inp && base === 'allowed_ticket_type_ids') {
            const cb = form.querySelector('[name="allowed_ticket_type_ids[]"]');
            inp = cb?.closest('[data-fsel]')?.querySelector('[data-fsel-trigger]') ?? cb;
        }
        if (!inp && base === 'unlocks_ticket_type_ids') {
            const cb = form.querySelector('[name="unlocks_ticket_type_ids[]"]');
            inp = cb?.closest('[data-fsel]')?.querySelector('[data-fsel-trigger]') ?? cb;
        }
        if (inp) {
            markInvalid(inp);
        }
    });
    if (summary instanceof HTMLElement && list instanceof HTMLElement) {
        const unique = Array.from(new Set(items.map((s) => String(s || '').trim()).filter(Boolean)));
        if (unique.length) {
            list.innerHTML = unique.map((m) => `<li>${escapeHtml(m)}</li>`).join('');
            summary.classList.remove('hidden');
        }
    }
}

function escapeHtml(str) {
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function clientValidateDiscount(form) {
    let ok = true;
    const code = form.querySelector('[name="code"]');
    if (code && !String(code.value || '').trim()) {
        const err = form.querySelector('[data-field-error="code"]');
        if (err) {
            err.textContent = 'Please enter a code.';
            err.classList.remove('hidden');
        }
        markInvalid(code);
        ok = false;
    }
    const dv = form.querySelector('[name="discount_value"]');
    if (dv) {
        const n = Number(dv.value);
        if (dv.value === '' || Number.isNaN(n) || n < 0) {
            const err = form.querySelector('[data-field-error="discount_value"]');
            if (err) {
                err.textContent = 'Enter a valid discount value (0 or greater).';
                err.classList.remove('hidden');
            }
            markInvalid(dv);
            ok = false;
        }
    }
    const scope = form.querySelector('[name="scope"]');
    if (scope && scope.value === 'ticket_specific') {
        const picked = form.querySelectorAll('input[name="applicable_ticket_type_ids[]"]:checked').length;
        if (picked === 0) {
            const err = form.querySelector('[data-field-error="applicable_ticket_type_ids"]');
            if (err) {
                err.textContent = 'Select at least one ticket type for ticket-specific scope.';
                err.classList.remove('hidden');
            }
            const ttTrigger = form.querySelector('[name="applicable_ticket_type_ids[]"]')
                ?.closest('[data-fsel]')?.querySelector('[data-fsel-trigger]');
            if (ttTrigger) markInvalid(ttTrigger);
            ok = false;
        }
    }
    return ok;
}

function clientValidateAccess(form) {
    let ok = true;
    const code = form.querySelector('[name="code"]');
    if (code && !String(code.value || '').trim()) {
        const err = form.querySelector('[data-field-error="code"]');
        if (err) {
            err.textContent = 'Please enter an access code.';
            err.classList.remove('hidden');
        }
        markInvalid(code);
        ok = false;
    }
    const ttBoxes = form.querySelectorAll('input[name="unlocks_ticket_type_ids[]"]:checked');
    if (!ttBoxes.length) {
        const err = form.querySelector('[data-field-error="unlocks_ticket_type_ids"]');
        if (err) {
            err.textContent = 'Choose at least one ticket type this code unlocks.';
            err.classList.remove('hidden');
        }
        const ttTrigger = form.querySelector('[name="unlocks_ticket_type_ids[]"]')
            ?.closest('[data-fsel]')?.querySelector('[data-fsel-trigger]');
        if (ttTrigger) markInvalid(ttTrigger);
        ok = false;
    }
    return ok;
}

function clientValidateDisplayLink(form) {
    let ok = true;
    const boxes = form.querySelectorAll('input[name="allowed_ticket_type_ids[]"]:checked');
    if (!boxes.length) {
        const err = form.querySelector('[data-field-error="allowed_ticket_type_ids"]');
        if (err) {
            err.textContent = 'Select at least one ticket type to show with this link.';
            err.classList.remove('hidden');
        }
        const dlTrigger = form.querySelector('[name="allowed_ticket_type_ids[]"]')
            ?.closest('[data-fsel]')?.querySelector('[data-fsel-trigger]');
        if (dlTrigger) markInvalid(dlTrigger);
        ok = false;
    }
    return ok;
}

function runClientValidate(form) {
    const kind = form.getAttribute('data-promo-validate');
    if (kind === 'discount') {
        return clientValidateDiscount(form);
    }
    if (kind === 'access') {
        return clientValidateAccess(form);
    }
    if (kind === 'display') {
        return clientValidateDisplayLink(form);
    }
    return true;
}

function wireLiveClear(form) {
    form.querySelectorAll('[data-promo-input]').forEach((inp) => {
        const ev =
            inp.type === 'checkbox' || inp.type === 'radio' || inp.tagName === 'SELECT'
                ? 'change'
                : 'input';
        inp.addEventListener(ev, () => {
            inp.classList.remove(...INVALID_RING);
            const rawName = inp.getAttribute('name') || '';
            const base = rawName.replace(/\[\]$/, '');
            const err = form.querySelector(`[data-field-error="${CSS.escape(base)}"]`);
            if (!err) {
                return;
            }
            let valid = false;
            if (inp.matches('select[multiple]')) {
                valid = [...inp.selectedOptions].length > 0;
            } else if (inp.type === 'checkbox' && rawName.endsWith('[]')) {
                valid =
                    form.querySelectorAll(`input[name="${CSS.escape(rawName)}"]:checked`).length > 0;
            } else if (inp.type === 'checkbox') {
                valid = inp.checked;
            } else {
                valid = String(inp.value || '').trim() !== '';
            }
            if (valid) {
                err.textContent = '';
                err.classList.add('hidden');
            }
            if (inp.type === 'checkbox' && rawName.endsWith('[]')) {
                form
                    .querySelectorAll(`input[name="${CSS.escape(rawName)}"]`)
                    .forEach((c) => c.classList.remove(...INVALID_RING));
                const fselTrigger = inp.closest('[data-fsel]')?.querySelector('[data-fsel-trigger]');
                if (fselTrigger) fselTrigger.classList.remove(...INVALID_RING);
            }
        });
    });
}

/* ─── fSelect-style checkbox multiselect ─────────────────────────────── */
function esc(s) {
    return String(s)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function initOneFsel(root) {
    if (root.dataset.fselBound === '1') return;
    root.dataset.fselBound = '1';

    const trigger = root.querySelector('[data-fsel-trigger]');
    const panel = root.querySelector('[data-fsel-panel]');
    const searchInput = root.querySelector('[data-fsel-search]');
    const listEl = root.querySelector('[data-fsel-list]');
    if (!trigger || !panel) return;

    const allCheckboxes = () => Array.from(root.querySelectorAll('input[type="checkbox"]'));
    const allOptions = () => Array.from(root.querySelectorAll('.fsel-option'));

    /* open / close */
    function open() {
        panel.hidden = false;
        trigger.setAttribute('aria-expanded', 'true');
        if (searchInput) {
            searchInput.value = '';
            filterOptions('');
            requestAnimationFrame(() => searchInput.focus());
        }
    }
    function close() {
        panel.hidden = true;
        trigger.setAttribute('aria-expanded', 'false');
    }

    /* trigger chips */
    function refreshTrigger() {
        trigger.querySelectorAll('.fsel-chip').forEach((c) => c.remove());
        const ph = trigger.querySelector('[data-fsel-ph]');
        const checked = allCheckboxes().filter((cb) => cb.checked);

        if (checked.length === 0) {
            if (ph) ph.hidden = false;
            return;
        }
        if (ph) ph.hidden = true;

        const show = checked.slice(0, 3);
        const rest = checked.length - show.length;
        const arrow = trigger.querySelector('.fsel-arrow');

        show.forEach((cb) => {
            const label =
                cb.closest('.fsel-option')?.querySelector('.fsel-option-text')?.textContent?.trim() ??
                cb.value;
            const chip = document.createElement('span');
            chip.className = 'fsel-chip';
            chip.innerHTML = `<span>${esc(label)}</span><button type="button" data-fsel-remove="${esc(cb.value)}" tabindex="-1" aria-label="Remove">&times;</button>`;
            trigger.insertBefore(chip, arrow);
        });

        if (rest > 0) {
            const more = document.createElement('span');
            more.className = 'fsel-chip fsel-chip-more';
            more.textContent = `+${rest}`;
            trigger.insertBefore(more, arrow);
        }
    }

    /* search filter */
    function filterOptions(q) {
        const lower = q.trim().toLowerCase();
        let visible = 0;
        allOptions().forEach((opt) => {
            const text = opt.querySelector('.fsel-option-text')?.textContent?.toLowerCase() ?? '';
            const match = !lower || text.includes(lower);
            opt.hidden = !match;
            if (match) visible++;
        });
        let empty = listEl?.querySelector('.fsel-no-results');
        if (visible === 0) {
            if (!empty && listEl) {
                empty = document.createElement('p');
                empty.className = 'fsel-no-results';
                empty.textContent = 'No options found.';
                listEl.appendChild(empty);
            }
            if (empty) empty.hidden = false;
        } else if (empty) {
            empty.hidden = true;
        }
    }

    /* events */
    trigger.addEventListener('click', (e) => {
        const removeBtn = e.target.closest('[data-fsel-remove]');
        if (removeBtn) {
            e.stopPropagation();
            const val = removeBtn.dataset.fselRemove;
            const cb = allCheckboxes().find((c) => c.value === val);
            if (cb) {
                cb.checked = false;
                cb.dispatchEvent(new Event('change', { bubbles: true }));
            }
            refreshTrigger();
            return;
        }
        if (panel.hidden) open();
        else close();
    });

    if (searchInput) {
        searchInput.addEventListener('input', () => filterOptions(searchInput.value));
    }

    allCheckboxes().forEach((cb) => cb.addEventListener('change', refreshTrigger));

    document.addEventListener('click', (e) => {
        if (!root.contains(e.target)) close();
    });

    refreshTrigger();
}

export function initFselDropdowns() {
    document.querySelectorAll('[data-fsel]').forEach(initOneFsel);
}
/* ──────────────────────────────────────────────────────────────────────── */

export function bindOrganizerPromoAjaxForms() {
    document.querySelectorAll('form[data-organizer-ajax-form]').forEach((form) => {
        if (!(form instanceof HTMLFormElement)) {
            return;
        }
        if (form.dataset.promoAjaxBound === '1') {
            return;
        }
        form.dataset.promoAjaxBound = '1';
        wireLiveClear(form);
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            clearFieldErrors(form);
            if (!runClientValidate(form)) {
                return;
            }
            const submitBtn = form.querySelector('[type="submit"]');
            const label = submitBtn instanceof HTMLButtonElement ? submitBtn.textContent : '';
            if (submitBtn instanceof HTMLButtonElement) {
                submitBtn.disabled = true;
                submitBtn.dataset._orig = label;
                submitBtn.textContent = 'Saving…';
            }
            try {
                const fd = new FormData(form);
                const res = await fetch(form.action, {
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
                    if (typeof window.adminToast === 'function') {
                        window.adminToast(msg, 'error');
                    } else {
                        showToast(msg, 'error');
                    }
                    return;
                }
                const okMsg = (typeof data.message === 'string' && data.message) || 'Saved.';
                if (typeof window.adminToast === 'function') {
                    window.adminToast(okMsg, 'success');
                } else {
                    showToast(okMsg, 'success');
                }
                if (typeof data.redirect === 'string' && data.redirect) {
                    window.location.assign(data.redirect);
                }
            } catch {
                if (typeof window.adminToast === 'function') {
                    window.adminToast('Network error. Please try again.', 'error');
                } else {
                    showToast('Network error. Please try again.', 'error');
                }
            } finally {
                if (submitBtn instanceof HTMLButtonElement) {
                    submitBtn.disabled = false;
                    submitBtn.textContent = submitBtn.dataset._orig || label || 'Save';
                }
            }
        });
    });
}

/** Filters rows in the active promo hub tab (optional client-side search). */
export function bindPromoHubSearch() {
    const root = document.querySelector('[data-promo-hub]');
    const input = document.querySelector('[data-promo-hub-search]');
    if (!(root instanceof HTMLElement) || !(input instanceof HTMLInputElement)) {
        return;
    }
    input.addEventListener('input', () => {
        const q = input.value.trim().toLowerCase();
        const panel = root.querySelector('[data-promo-hub-panel]:not(.hidden)');
        if (!(panel instanceof HTMLElement)) {
            return;
        }
        panel.querySelectorAll('tbody tr[data-search-text]').forEach((row) => {
            const hay = row.getAttribute('data-search-text') || '';
            row.classList.toggle('hidden', q !== '' && !hay.includes(q));
        });
    });
}

/**
 * Kebab row actions on Discount & access hub tables (same behavior as order listing menus).
 */
export function bindPromoHubRowActionMenus() {
    const hub = document.querySelector('[data-promo-hub]');
    if (!(hub instanceof HTMLElement) || hub.dataset.promoHubActionsBound === '1') {
        return;
    }
    if (!hub.querySelector('.js-actions-menu-trigger')) {
        return;
    }
    hub.dataset.promoHubActionsBound = '1';

    function clearActionMenuAnchor(panel) {
        panel.style.position = '';
        panel.style.top = '';
        panel.style.right = '';
        panel.style.left = '';
        panel.style.bottom = '';
        panel.style.width = '';
        panel.style.minWidth = '';
        panel.style.zIndex = '';
        panel.style.maxHeight = '';
        panel.style.overflowY = '';
    }

    function anchorActionMenuPanel(trigger, panel) {
        const r = trigger.getBoundingClientRect();
        const gap = 4;
        panel.style.position = 'fixed';
        panel.style.top = `${Math.round(r.bottom + gap)}px`;
        panel.style.right = `${Math.round(window.innerWidth - r.right)}px`;
        panel.style.left = 'auto';
        panel.style.bottom = 'auto';
        panel.style.width = 'max-content';
        panel.style.minWidth = '12.5rem';
        panel.style.zIndex = '2000';
        panel.style.maxHeight = `${Math.max(160, window.innerHeight - 16)}px`;
        panel.style.overflowY = 'auto';

        window.requestAnimationFrame(() => {
            const pr = panel.getBoundingClientRect();
            if (pr.bottom > window.innerHeight - 8) {
                const desiredTop = Math.round(r.top - gap - pr.height);
                panel.style.top = `${Math.max(8, desiredTop)}px`;
            }
        });
    }

    function closeAllHubActionMenus() {
        hub.querySelectorAll('.js-actions-menu-panel.is-open').forEach((panel) => {
            clearActionMenuAnchor(panel);
            panel.classList.remove('is-open');
            const root = panel.closest('.js-actions-menu');
            const trig = root?.querySelector('.js-actions-menu-trigger');
            if (trig) {
                trig.setAttribute('aria-expanded', 'false');
            }
        });
    }

    hub.querySelectorAll('.js-actions-menu-trigger').forEach((trigger) => {
        trigger.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            const root = trigger.closest('.js-actions-menu');
            const panel = root?.querySelector('.js-actions-menu-panel');
            if (!panel) return;
            const willOpen = !panel.classList.contains('is-open');
            closeAllHubActionMenus();
            if (willOpen) {
                panel.classList.add('is-open');
                trigger.setAttribute('aria-expanded', 'true');
                anchorActionMenuPanel(trigger, panel);
            }
        });
    });

    document.addEventListener('click', () => closeAllHubActionMenus());
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeAllHubActionMenus();
    });
    window.addEventListener('scroll', () => closeAllHubActionMenus(), true);
    window.addEventListener('resize', () => closeAllHubActionMenus());
}

function toastOk(msg) {
    if (typeof window.adminToast === 'function') {
        window.adminToast(msg, 'success');
    } else {
        showToast(msg, 'success');
    }
}

function toastErr(msg) {
    if (typeof window.adminToast === 'function') {
        window.adminToast(msg, 'error');
    } else {
        showToast(msg, 'error');
    }
}

async function copyUrlToClipboard(url) {
    if (navigator.clipboard?.writeText) {
        await navigator.clipboard.writeText(url);
        return;
    }
    const ta = document.createElement('textarea');
    ta.value = url;
    ta.setAttribute('readonly', '');
    ta.style.position = 'fixed';
    ta.style.left = '-9999px';
    document.body.appendChild(ta);
    ta.select();
    document.execCommand('copy');
    ta.remove();
}

/**
 * Copy limited display link + “send by email” modal on Discount & access hub.
 */
export function bindPromoDisplayLinkShare() {
    const hub = document.querySelector('[data-promo-hub]');
    const modal = document.querySelector('[data-display-link-email-modal]');
    if (!(hub instanceof HTMLElement) || !(modal instanceof HTMLElement)) {
        return;
    }

    const form = modal.querySelector('[data-display-link-email-form]');
    const input = modal.querySelector('#display-link-email-input');
    const errEl = modal.querySelector('[data-display-link-email-error]');
    const urlEl = modal.querySelector('[data-display-link-email-url]');
    const labelEl = modal.querySelector('[data-display-link-email-label]');
    const submitBtn = modal.querySelector('[data-display-link-email-submit]');

    /** @type {string} */
    let pendingSendUrl = '';
    /** @type {AbortController | null} */
    let sendAbort = null;

    function submitBtnLabels() {
        if (!(submitBtn instanceof HTMLButtonElement)) {
            return { def: 'Send email', busy: 'Sending…' };
        }
        const def =
            submitBtn.getAttribute('data-email-submit-default')?.trim() ||
            submitBtn.textContent?.trim() ||
            'Send email';
        const busy = submitBtn.getAttribute('data-email-submit-busy')?.trim() || 'Sending…';
        return { def, busy };
    }

    /** Disables submit and shows busy label while the JSON request is in flight. */
    function setSendUiBusy(on) {
        const { def, busy } = submitBtnLabels();
        if (submitBtn instanceof HTMLButtonElement) {
            submitBtn.disabled = !!on;
            submitBtn.setAttribute('aria-busy', on ? 'true' : 'false');
            submitBtn.textContent = on ? busy : def;
        }
        if (input instanceof HTMLInputElement) {
            input.readOnly = !!on;
        }
    }

    function setModalErr(msg) {
        if (!errEl) return;
        if (!msg) {
            errEl.textContent = '';
            errEl.classList.add('oam-field-msg--hidden');
            return;
        }
        errEl.textContent = msg;
        errEl.classList.remove('oam-field-msg--hidden');
    }

    function openModal(sendUrl, linkUrl, linkLabel) {
        pendingSendUrl = sendUrl;
        if (urlEl) urlEl.textContent = linkUrl;
        if (labelEl) {
            const t = linkLabel.trim();
            labelEl.textContent = t;
            labelEl.classList.toggle('hidden', t === '');
        }
        if (input instanceof HTMLInputElement) {
            input.value = '';
            input.focus();
        }
        setModalErr('');
        sendAbort?.abort();
        sendAbort = null;
        setSendUiBusy(false);
        modal.style.display = 'flex';
        modal.setAttribute('aria-hidden', 'false');
    }

    function closeModal() {
        sendAbort?.abort();
        sendAbort = null;
        pendingSendUrl = '';
        modal.style.display = 'none';
        modal.setAttribute('aria-hidden', 'true');
        setModalErr('');
        if (input instanceof HTMLInputElement) input.value = '';
        setSendUiBusy(false);
    }

    hub.addEventListener('click', async (e) => {
        const copyBtn = e.target instanceof Element ? e.target.closest('[data-promo-copy-url]') : null;
        if (copyBtn instanceof HTMLElement) {
            e.preventDefault();
            const url = copyBtn.getAttribute('data-promo-copy-url') || '';
            if (!url) return;
            try {
                await copyUrlToClipboard(url);
                toastOk('Link copied to clipboard.');
            } catch {
                toastErr('Could not copy. Copy the link manually.');
            }
            return;
        }

        const openBtn = e.target instanceof Element ? e.target.closest('[data-display-link-email-open]') : null;
        if (openBtn instanceof HTMLElement) {
            e.preventDefault();
            const sendUrl = openBtn.getAttribute('data-email-send-url') || '';
            const linkUrl = openBtn.getAttribute('data-link-url') || '';
            const linkLabel = openBtn.getAttribute('data-link-label') || '';
            if (!sendUrl) return;
            openModal(sendUrl, linkUrl, linkLabel);
        }
    });

    modal.addEventListener('click', (e) => {
        if (e.target === modal) {
            closeModal();
        }
        const closeBtn = e.target instanceof Element ? e.target.closest('[data-display-link-email-close]') : null;
        if (closeBtn) {
            e.preventDefault();
            closeModal();
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape') return;
        if (modal.style.display === 'flex') {
            closeModal();
        }
    });

    form?.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!(input instanceof HTMLInputElement) || !pendingSendUrl) return;
        const email = input.value.trim();
        if (!email) {
            setModalErr('Please enter an email address.');
            return;
        }
        setModalErr('');
        sendAbort?.abort();
        sendAbort = new AbortController();
        setSendUiBusy(true);
        try {
            const res = await fetch(pendingSendUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': readCsrf(),
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({ email }),
                signal: sendAbort.signal,
            });
            const data = await res.json().catch(() => ({}));
            if (res.status === 422) {
                const flat =
                    data.errors && typeof data.errors === 'object'
                        ? Object.values(data.errors).flat()
                        : [];
                const first = flat.length ? String(flat[0]) : typeof data.message === 'string' ? data.message : '';
                setModalErr(first || 'Invalid input.');
                return;
            }
            if (!res.ok) {
                toastErr(typeof data.message === 'string' ? data.message : 'Could not send email.');
                return;
            }
            toastOk(typeof data.message === 'string' ? data.message : 'Link sent.');
            closeModal();
        } catch (err) {
            if (err && typeof err === 'object' && 'name' in err && err.name === 'AbortError') {
                return;
            }
            toastErr('Network error. Please try again.');
        } finally {
            sendAbort = null;
            if (modal.getAttribute('aria-hidden') !== 'true') {
                setSendUiBusy(false);
            }
        }
    });
}
