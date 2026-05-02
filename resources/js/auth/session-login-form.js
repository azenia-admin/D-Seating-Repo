import {
    applyAdminFieldErrorsFromServer,
    clearAdminFieldError,
    clearAllAdminFieldErrors,
    isValidEmailFormat,
    setAdminFieldError,
} from '../admin/form-field-errors';
import { showAdminToast } from '../admin/toast';

// ─────────────────────────────────────────────────────────────────────────────
// Shared helpers
// ─────────────────────────────────────────────────────────────────────────────

function setSubmitLoading(submitBtn, label, loading, processingText) {
    submitBtn?.setAttribute('disabled', 'disabled');
    submitBtn?.setAttribute('aria-busy', 'true');
    label?.classList.add('hidden');
    if (loading) {
        loading.textContent = processingText;
        loading.classList.remove('hidden');
    }
}

function restoreSubmitState(submitBtn, label, loading) {
    submitBtn?.removeAttribute('disabled');
    submitBtn?.removeAttribute('aria-busy');
    label?.classList.remove('hidden');
    loading?.classList.add('hidden');
}

function getSubmitEls(form) {
    return {
        submitBtn: form.querySelector('[data-login-submit]'),
        label: form.querySelector('[data-login-label]'),
        loading: form.querySelector('[data-login-loading]'),
    };
}

async function submitForm(form, url, csrfTokenFn, onErrors) {
    const { submitBtn, label, loading } = getSubmitEls(form);
    const msg = form.dataset.labelProcessing ?? 'Processing...';

    setSubmitLoading(submitBtn, label, loading, msg);

    const fd = new FormData(form);
    const remember = form.querySelector('input[name="remember"]');
    if (remember && !remember.checked) {
        fd.delete('remember');
    }

    try {
        const res = await fetch(url, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfTokenFn(),
            },
            body: fd,
            credentials: 'same-origin',
        });

        const data = await res.json().catch(() => ({}));

        if (res.status === 422 && data.errors) {
            onErrors(data.errors);
            restoreSubmitState(submitBtn, label, loading);
            return;
        }

        if (!res.ok) {
            showAdminToast('error', data.message ?? 'Something went wrong. Please try again.');
            restoreSubmitState(submitBtn, label, loading);
            return;
        }

        if (data.redirect) {
            window.location.assign(data.redirect);
            return;
        }

        restoreSubmitState(submitBtn, label, loading);
    } catch {
        showAdminToast('error', 'Network error. Please try again.');
        restoreSubmitState(submitBtn, label, loading);
    }
}

// ─────────────────────────────────────────────────────────────────────────────
// Login form
// ─────────────────────────────────────────────────────────────────────────────

function readLoginMessages(form) {
    return {
        emailRequired: form.dataset.msgEmailRequired ?? 'Please enter your email address.',
        emailInvalid: form.dataset.msgEmailInvalid ?? 'Enter a valid email address.',
        passwordRequired: form.dataset.msgPasswordRequired ?? 'Please enter your password.',
        passwordMax: form.dataset.msgPasswordMax ?? 'Password may not be greater than 255 characters.',
    };
}

function validateLoginClient(form) {
    const msg = readLoginMessages(form);
    const email = (form.querySelector('[name="email"]')?.value ?? '').trim();
    const password = form.querySelector('[name="password"]')?.value ?? '';
    /** @type {Record<string, string>} */
    const errors = {};

    if (!email) {
        errors.email = msg.emailRequired;
    } else if (!isValidEmailFormat(email)) {
        errors.email = msg.emailInvalid;
    }

    if (!password) {
        errors.password = msg.passwordRequired;
    } else if (password.length > 255) {
        errors.password = msg.passwordMax;
    }

    return errors;
}

function validateSingleLoginField(form, fieldName) {
    const msg = readLoginMessages(form);

    if (fieldName === 'email') {
        const email = (form.querySelector('[name="email"]')?.value ?? '').trim();
        if (!email) { clearAdminFieldError(form, 'email'); return; }
        if (isValidEmailFormat(email)) {
            clearAdminFieldError(form, 'email');
        } else {
            setAdminFieldError(form, 'email', msg.emailInvalid);
        }
        return;
    }

    if (fieldName === 'password') {
        const password = form.querySelector('[name="password"]')?.value ?? '';
        if (!password) { clearAdminFieldError(form, 'password'); return; }
        if (password.length > 255) {
            setAdminFieldError(form, 'password', msg.passwordMax);
        } else {
            clearAdminFieldError(form, 'password');
        }
    }
}

/**
 * @param {HTMLFormElement} form
 * @param {() => string} csrfTokenFn
 */
export function bindSessionLoginForm(form, csrfTokenFn) {
    const url = form.dataset.loginUrl;
    if (!url) return;

    ['email', 'password'].forEach((name) => {
        form.querySelector(`[name="${name}"]`)?.addEventListener('input', () => {
            validateSingleLoginField(form, name);
        });
    });

    form.addEventListener('submit', async (e) => {
        e.preventDefault();

        const clientErrors = validateLoginClient(form);
        if (Object.keys(clientErrors).length > 0) {
            clearAllAdminFieldErrors(form);
            Object.entries(clientErrors).forEach(([name, text]) => setAdminFieldError(form, name, text));
            return;
        }

        clearAllAdminFieldErrors(form);

        await submitForm(form, url, csrfTokenFn, (serverErrors) => {
            applyAdminFieldErrorsFromServer(form, serverErrors);
        });
    });
}

export function bindAllSessionLoginForms(csrfTokenFn) {
    document.querySelectorAll('form[data-session-login-form]').forEach((el) => {
        if (el instanceof HTMLFormElement) bindSessionLoginForm(el, csrfTokenFn);
    });
}

// ─────────────────────────────────────────────────────────────────────────────
// Register form
// ─────────────────────────────────────────────────────────────────────────────

function readRegisterMessages(form) {
    return {
        firstNameRequired: form.dataset.msgFirstNameRequired ?? 'Please enter your first name.',
        firstNameMax: form.dataset.msgFirstNameMax ?? 'First name may not be longer than 100 characters.',
        lastNameRequired: form.dataset.msgLastNameRequired ?? 'Please enter your last name.',
        lastNameMax: form.dataset.msgLastNameMax ?? 'Last name may not be longer than 100 characters.',
        emailRequired: form.dataset.msgEmailRequired ?? 'Please enter your email address.',
        emailInvalid: form.dataset.msgEmailInvalid ?? 'Enter a valid email address.',
        passwordRequired: form.dataset.msgPasswordRequired ?? 'Please enter a password.',
        passwordMin: form.dataset.msgPasswordMin ?? 'Password must be at least 8 characters.',
        passwordMax: form.dataset.msgPasswordMax ?? 'Password may not be greater than 255 characters.',
        confirmRequired: form.dataset.msgConfirmRequired ?? 'Please confirm your password.',
        confirmMismatch: form.dataset.msgConfirmMismatch ?? 'Passwords do not match.',
    };
}

function validateRegisterClient(form) {
    const msg = readRegisterMessages(form);
    const firstName = (form.querySelector('[name="first_name"]')?.value ?? '').trim();
    const lastName = (form.querySelector('[name="last_name"]')?.value ?? '').trim();
    const email = (form.querySelector('[name="email"]')?.value ?? '').trim();
    const password = form.querySelector('[name="password"]')?.value ?? '';
    const confirm = form.querySelector('[name="password_confirmation"]')?.value ?? '';
    /** @type {Record<string, string>} */
    const errors = {};

    if (!firstName) {
        errors.first_name = msg.firstNameRequired;
    } else if (firstName.length > 100) {
        errors.first_name = msg.firstNameMax;
    }

    if (!lastName) {
        errors.last_name = msg.lastNameRequired;
    } else if (lastName.length > 100) {
        errors.last_name = msg.lastNameMax;
    }

    if (!email) {
        errors.email = msg.emailRequired;
    } else if (!isValidEmailFormat(email)) {
        errors.email = msg.emailInvalid;
    }

    if (!password) {
        errors.password = msg.passwordRequired;
    } else if (password.length < 8) {
        errors.password = msg.passwordMin;
    } else if (password.length > 255) {
        errors.password = msg.passwordMax;
    }

    if (!confirm) {
        errors.password_confirmation = msg.confirmRequired;
    } else if (password && confirm !== password) {
        errors.password_confirmation = msg.confirmMismatch;
    }

    return errors;
}

function validateSingleRegisterField(form, fieldName) {
    const msg = readRegisterMessages(form);

    if (fieldName === 'first_name') {
        const v = (form.querySelector('[name="first_name"]')?.value ?? '').trim();
        if (!v) { clearAdminFieldError(form, 'first_name'); return; }
        v.length > 100
            ? setAdminFieldError(form, 'first_name', msg.firstNameMax)
            : clearAdminFieldError(form, 'first_name');
        return;
    }

    if (fieldName === 'last_name') {
        const v = (form.querySelector('[name="last_name"]')?.value ?? '').trim();
        if (!v) { clearAdminFieldError(form, 'last_name'); return; }
        v.length > 100
            ? setAdminFieldError(form, 'last_name', msg.lastNameMax)
            : clearAdminFieldError(form, 'last_name');
        return;
    }

    if (fieldName === 'email') {
        const email = (form.querySelector('[name="email"]')?.value ?? '').trim();
        if (!email) { clearAdminFieldError(form, 'email'); return; }
        isValidEmailFormat(email)
            ? clearAdminFieldError(form, 'email')
            : setAdminFieldError(form, 'email', msg.emailInvalid);
        return;
    }

    if (fieldName === 'password') {
        const pw = form.querySelector('[name="password"]')?.value ?? '';
        if (!pw) { clearAdminFieldError(form, 'password'); return; }
        if (pw.length < 8) { setAdminFieldError(form, 'password', msg.passwordMin); return; }
        if (pw.length > 255) { setAdminFieldError(form, 'password', msg.passwordMax); return; }
        clearAdminFieldError(form, 'password');

        // Re-validate confirm if it already has a value
        const confirm = form.querySelector('[name="password_confirmation"]')?.value ?? '';
        if (confirm) validateSingleRegisterField(form, 'password_confirmation');
        return;
    }

    if (fieldName === 'password_confirmation') {
        const pw = form.querySelector('[name="password"]')?.value ?? '';
        const confirm = form.querySelector('[name="password_confirmation"]')?.value ?? '';
        if (!confirm) { clearAdminFieldError(form, 'password_confirmation'); return; }
        confirm !== pw
            ? setAdminFieldError(form, 'password_confirmation', msg.confirmMismatch)
            : clearAdminFieldError(form, 'password_confirmation');
    }
}

/**
 * @param {HTMLFormElement} form
 * @param {() => string} csrfTokenFn
 */
export function bindSessionRegisterForm(form, csrfTokenFn) {
    const url = form.dataset.registerUrl;
    if (!url) return;

    ['first_name', 'last_name', 'email', 'password', 'password_confirmation'].forEach((name) => {
        form.querySelector(`[name="${name}"]`)?.addEventListener('input', () => {
            validateSingleRegisterField(form, name);
        });
    });

    form.addEventListener('submit', async (e) => {
        e.preventDefault();

        const clientErrors = validateRegisterClient(form);
        if (Object.keys(clientErrors).length > 0) {
            clearAllAdminFieldErrors(form);
            Object.entries(clientErrors).forEach(([name, text]) => setAdminFieldError(form, name, text));
            // Focus the first errored field
            const firstErrorName = Object.keys(clientErrors)[0];
            form.querySelector(`[name="${firstErrorName}"]`)?.focus();
            return;
        }

        clearAllAdminFieldErrors(form);

        await submitForm(form, url, csrfTokenFn, (serverErrors) => {
            applyAdminFieldErrorsFromServer(form, serverErrors);
            const firstErrorName = Object.keys(serverErrors)[0];
            form.querySelector(`[name="${firstErrorName}"]`)?.focus();
        });
    });
}

export function bindAllSessionRegisterForms(csrfTokenFn) {
    document.querySelectorAll('form[data-session-register-form]').forEach((el) => {
        if (el instanceof HTMLFormElement) bindSessionRegisterForm(el, csrfTokenFn);
    });
}
