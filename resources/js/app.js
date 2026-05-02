import './bootstrap';
import './organizer-delete-modal';
import {
    bindOrganizerPromoAjaxForms,
    bindPromoDisplayLinkShare,
    bindPromoHubRowActionMenus,
    bindPromoHubSearch,
    initFselDropdowns,
} from './organizer/promo-forms';

import Alpine from 'alpinejs';
import { bindAllSessionLoginForms, bindAllSessionRegisterForms } from './auth/session-login-form';
import { bindProfileAjaxForms } from './profile-forms';
import { readBodyFlashToasts, showAdminToast, showToast } from './toast';

window.Alpine = Alpine;

Alpine.start();

window.showToast = showToast;
window.adminToast = showAdminToast;

function readCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
}

// Show session flash toasts (admin + organizer + guest layouts).
document.addEventListener('DOMContentLoaded', () => {
    readBodyFlashToasts();
    bindAllSessionLoginForms(readCsrfToken);
    bindAllSessionRegisterForms(readCsrfToken);
    initFselDropdowns();
    bindOrganizerPromoAjaxForms();
    bindProfileAjaxForms();
    bindPromoHubSearch();
    bindPromoDisplayLinkShare();
    bindPromoHubRowActionMenus();

    // Admin logout: submit a hidden POST form so CSRF is included.
    document.querySelectorAll('[data-admin-logout]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const url = btn.getAttribute('data-logout-url');
            if (!url) return;
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = url;
            const csrf = document.createElement('input');
            csrf.type = 'hidden';
            csrf.name = '_token';
            csrf.value = readCsrfToken();
            form.appendChild(csrf);
            document.body.appendChild(form);
            form.submit();
        });
    });
});

// Fix occasional "double click" navigation in organizer sidebar tabs.
// Only applies to organizer sidebar links (dashboard tabs).
document.addEventListener(
    'click',
    (e) => {
        const target = e.target;
        if (!(target instanceof Element)) return;

        // Grouped sidebar sections (Registration)
        const sectionHeader = target.closest('.menu-section-header');
        if (sectionHeader) {
            // Respect modifier keys and non-left clicks.
            if (e instanceof MouseEvent) {
                if (e.button !== 0) return;
                if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
            }

            const section = sectionHeader.closest('.menu-section');
            if (section instanceof HTMLElement) {
                e.preventDefault();
                section.classList.toggle('open');
                sectionHeader.setAttribute(
                    'aria-expanded',
                    section.classList.contains('open') ? 'true' : 'false',
                );
                return;
            }
        }

        const link = target.closest('a.org-nav-link');
        if (!link) return;

        // Ignore disabled placeholders.
        if (link.classList.contains('org-nav-link-disabled')) {
            e.preventDefault();
            return;
        }

        // Respect modifier keys and non-left clicks.
        if (e instanceof MouseEvent) {
            if (e.button !== 0) return;
            if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        }

        const href = link.getAttribute('href') || '';
        if (!href || href === '#') return;

        // If something else prevents default, force navigation on first click.
        e.preventDefault();
        window.location.assign(link.href);
    },
    true,
);

// Event Wizard Step 1: enable Continue when selected
document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('[data-wizard-step1]');
    if (!(form instanceof HTMLFormElement)) return;
    const next = form.querySelector('[data-wizard-step1-next]');
    if (!(next instanceof HTMLButtonElement)) return;

    const fundraisingInput = form.querySelector('input[name="modules[]"][value="fundraising"]');
    const rail2 = document.querySelector('[data-wizard-rail-mode="2"]');
    const rail3 = document.querySelector('[data-wizard-rail-mode="3"]');
    const sub2 = document.querySelector('[data-wizard-subtitle-2]');
    const sub3 = document.querySelector('[data-wizard-subtitle-3]');

    const syncRails = () => {
        const fundraisingOn =
            fundraisingInput instanceof HTMLInputElement && fundraisingInput.checked;
        if (rail2 instanceof HTMLElement) rail2.classList.toggle('hidden', fundraisingOn);
        if (rail3 instanceof HTMLElement) rail3.classList.toggle('hidden', !fundraisingOn);
        if (sub2 instanceof HTMLElement) sub2.classList.toggle('hidden', fundraisingOn);
        if (sub3 instanceof HTMLElement) sub3.classList.toggle('hidden', !fundraisingOn);
    };

    const sync = () => {
        const inputs = Array.from(form.querySelectorAll('input[name="modules[]"]'));
        const checkedCount = inputs.filter((i) => i instanceof HTMLInputElement && i.checked).length;
        next.disabled = checkedCount === 0;

        // Update card visual state for multi-select (no server rerender)
        inputs.forEach((i) => {
            if (!(i instanceof HTMLInputElement)) return;
            const card = i.closest('.option-card');
            if (!(card instanceof HTMLElement)) return;
            card.classList.toggle('option-card-on', i.checked);
            card.classList.toggle('option-card-off', !i.checked);
        });

        syncRails();
    };

    form.addEventListener('change', sync);
    sync();
});

// Event Wizard Step 2: multi-select card state
document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('[data-wizard-step2]');
    if (!(form instanceof HTMLFormElement)) return;

    const sync = () => {
        const inputs = Array.from(form.querySelectorAll('input[name="fundraising_tools[]"]'));
        inputs.forEach((i) => {
            if (!(i instanceof HTMLInputElement)) return;
            const card = i.closest('.option-card');
            if (!(card instanceof HTMLElement)) return;
            card.classList.toggle('option-card-on', i.checked);
            card.classList.toggle('option-card-off', !i.checked);
        });
    };

    form.addEventListener('change', sync);
    sync();
});

// Event Details form helpers (Organizer)
document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('[data-event-details-form]');
    if (!(form instanceof HTMLFormElement)) return;

    // Feature card active state (based on checkbox).
    form.querySelectorAll('[data-feature-card]').forEach((card) => {
        const checkbox = card.querySelector('input[type="checkbox"]');
        if (!(checkbox instanceof HTMLInputElement)) return;

        const sync = () => {
            card.classList.toggle('ed-feature-active', checkbox.checked);
        };
        checkbox.addEventListener('change', sync);
        sync();
    });

    // Image preview
    const img = form.querySelector('[data-image-preview]');
    const fileInput = form.querySelector('[data-image-input]');
    if (img instanceof HTMLImageElement && fileInput instanceof HTMLInputElement) {
        fileInput.addEventListener('change', () => {
            const f = fileInput.files?.[0];
            if (!f) return;
            const url = URL.createObjectURL(f);
            img.src = url;
        });
    }

});

// Event Wizard Step 3 helpers (slug + URL)
document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('[data-wizard-step3]');
    if (!(form instanceof HTMLFormElement)) return;

    const nameInput = form.querySelector('[data-wizard-event-name]');
    const slugInput = form.querySelector('[data-wizard-slug]');
    const urlInput = form.querySelector('[data-wizard-event-url]');

    if (!(nameInput instanceof HTMLInputElement)) return;
    if (!(slugInput instanceof HTMLInputElement)) return;
    if (!(urlInput instanceof HTMLInputElement)) return;

    const baseUrl = urlInput.value.split('/').slice(0, -1).join('/') || urlInput.value;

    const toSlug = (v) => {
        const s = String(v || '')
            .toLowerCase()
            .trim()
            .replace(/['"]/g, '')
            .replace(/[^a-z0-9\s-]/g, '')
            .replace(/\s+/g, '-')
            .replace(/-+/g, '-')
            .replace(/^-|-$/g, '');
        return s || 'event';
    };

    const sync = () => {
        const slug = toSlug(nameInput.value);
        slugInput.value = slug;
        urlInput.value = `${baseUrl}/${slug}`;
    };

    nameInput.addEventListener('input', sync);
    // Initial sync (handles old() values)
    sync();
});
