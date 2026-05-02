{{-- #team-member-form: data-team-ajax="1", data-action, data-redirect, data-processing-label, data-submit-label, data-required="comma,list" --}}
<script>
(function () {
    const form = document.getElementById('team-member-form');
    if (!form || form.dataset.teamAjax !== '1') return;

    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const action = form.dataset.action || '';
    const redirectUrl = form.dataset.redirect || '';
    const processingLabel = form.dataset.processingLabel || '…';
    const submitLabelDefault = form.dataset.submitLabel || '';
    const requiredList = (form.dataset.required || '').split(',').map(function (s) { return s.trim(); }).filter(Boolean);

    const submitBtn = form.querySelector('[data-team-member-submit]');
    if (!submitBtn) return;

    function fieldInput(name) {
        return form.querySelector('.team-field-input[name="' + name + '"]');
    }
    function fieldErrorEl(name) {
        return form.querySelector('[data-field-error="' + name + '"]');
    }
    function clearFieldError(name) {
        const input = fieldInput(name);
        const err = fieldErrorEl(name);
        if (err) {
            err.textContent = '';
            if (!err.classList.contains('hidden')) {
                err.classList.add('hidden');
            }
        }
        if (input) {
            input.classList.remove('border-red-500', 'ring-1', 'ring-red-200');
            if (!input.classList.contains('bg-slate-50')) {
                input.classList.add('border-slate-300');
            }
        }
    }
    function setFieldError(name, message) {
        const input = fieldInput(name);
        const err = fieldErrorEl(name);
        if (err) {
            err.textContent = message;
            err.classList.remove('hidden');
        }
        if (input) {
            input.classList.remove('border-slate-300');
            input.classList.add('border-red-500', 'ring-1', 'ring-red-200');
        }
    }
    function clearAllErrors() {
        form.querySelectorAll('[data-field-error]').forEach(function (el) {
            var key = el.getAttribute('data-field-error');
            if (key) clearFieldError(key);
        });
    }

    function isNonEmpty(v) {
        return (v || '').trim() !== '';
    }
    function isValidEmail(v) {
        if (!isNonEmpty(v)) return false;
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(String(v).trim());
    }

    function validateOptionalMax(name, max, labelKey) {
        const input = fieldInput(name);
        if (!input || input.disabled) return true;
        var val = input.value || '';
        if (!isNonEmpty(val)) return true;
        if (String(val).trim().length > max) {
            setFieldError(name, labelKey);
            return false;
        }
        return true;
    }

    function validateField(name) {
        const input = fieldInput(name);
        if (!input || input.disabled) return true;
        const val = input.value || '';

        if (name === 'email') {
            if (!isNonEmpty(val)) {
                setFieldError(name, @json(__('Please enter an email address.')));
                return false;
            }
            if (!isValidEmail(val)) {
                setFieldError(name, @json(__('Enter a valid email address.')));
                return false;
            }
            return true;
        }
        if (name === 'role') {
            if (!isNonEmpty(val)) {
                setFieldError(name, @json(__('Please choose a role.')));
                return false;
            }
            return true;
        }
        if (name === 'first_name') {
            if (!requiredList.includes('first_name')) {
                if (isNonEmpty(val) && String(val).trim().length > 120) {
                    setFieldError(name, @json(__('First name may not be longer than 120 characters.')));
                    return false;
                }
                return true;
            }
            if (!isNonEmpty(val)) {
                setFieldError(name, @json(__('Please enter a first name.')));
                return false;
            }
            if (String(val).trim().length > 120) {
                setFieldError(name, @json(__('First name may not be longer than 120 characters.')));
                return false;
            }
            return true;
        }
        return true;
    }

    function validateOptionalFields() {
        var ok = true;
        if (!validateOptionalMax('last_name', 120, @json(__('Last name may not be longer than 120 characters.')))) ok = false;
        if (!validateOptionalMax('phone', 40, @json(__('Phone may not be longer than 40 characters.')))) ok = false;
        if (!validateOptionalMax('title', 120, @json(__('Title may not be longer than 120 characters.')))) ok = false;
        var note = fieldInput('note');
        if (note && !note.disabled && isNonEmpty(note.value) && String(note.value).length > 2000) {
            setFieldError('note', @json(__('Note may not be longer than 2000 characters.')));
            ok = false;
        }
        return ok;
    }

    function validateAllClient() {
        clearAllErrors();
        var ok = true;
        requiredList.forEach(function (name) {
            if (!validateField(name)) ok = false;
        });
        if (!validateField('first_name')) ok = false;
        if (!validateOptionalFields()) ok = false;
        return ok;
    }

    function applyServerErrors(errors) {
        if (!errors || typeof errors !== 'object') return;
        Object.keys(errors).forEach(function (key) {
            var msgs = errors[key];
            if (Array.isArray(msgs) && msgs[0]) setFieldError(key, msgs[0]);
        });
    }

    function wireClearOnInput() {
        form.querySelectorAll('.team-field-input').forEach(function (input) {
            var name = input.getAttribute('name');
            if (!name || name === '_token' || name === '_method') return;
            var ev = input.tagName === 'SELECT' ? 'change' : 'input';
            input.addEventListener(ev, function () {
                clearFieldError(name);
                validateField(name);
                validateOptionalFields();
                var err = fieldErrorEl(name);
                if (err && !err.textContent.trim()) clearFieldError(name);
            });
        });
    }

    form.addEventListener('submit', async function (e) {
        e.preventDefault();
        clearAllErrors();
        if (!validateAllClient()) return;

        var originalLabel = submitBtn.getAttribute('data-label-default') || submitBtn.textContent;
        submitBtn.setAttribute('data-label-default', originalLabel);
        submitBtn.disabled = true;
        submitBtn.setAttribute('aria-busy', 'true');
        submitBtn.textContent = processingLabel;

        var navigated = false;
        try {
            var fd = new FormData(form);
            var res = await fetch(action, {
                method: 'POST',
                body: fd,
                headers: {
                    'X-CSRF-TOKEN': csrf,
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            });
            var data = {};
            try {
                data = await res.json();
            } catch (ignore) {}

            if (res.status === 422 && data.errors) {
                applyServerErrors(data.errors);
                return;
            }

            if (!res.ok) {
                var msg = data.message || @json(__('Something went wrong. Please try again.'));
                if (typeof window.showToast === 'function') window.showToast(msg, 'error');
                else document.body.setAttribute('data-admin-toast-error', msg);
                return;
            }

            var okMsg = data.message || '';
            if (data.redirect) {
                try {
                    sessionStorage.setItem('pendingToastSuccess', okMsg);
                } catch (e2) {}
                navigated = true;
                window.location.href = data.redirect;
                return;
            }
            if (typeof window.showToast === 'function') window.showToast(okMsg, 'success');
        } finally {
            if (!navigated && submitBtn.isConnected) {
                submitBtn.disabled = false;
                submitBtn.removeAttribute('aria-busy');
                submitBtn.textContent = submitBtn.getAttribute('data-label-default') || submitLabelDefault || originalLabel;
            }
        }
    });

    wireClearOnInput();
})();
</script>
