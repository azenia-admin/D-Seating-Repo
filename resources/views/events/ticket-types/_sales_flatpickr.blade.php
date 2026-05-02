{{-- Same Flatpickr setup as event create wizard (step 3) --}}
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var dtOpts = {
        enableTime: true,
        dateFormat: 'Y-m-dTH:i',
        altInput: true,
        altFormat: 'm/d/Y H:i',
        time_24hr: true,
        allowInput: false,
    };
    var startEl = document.getElementById('sales_start_at');
    var endEl = document.getElementById('sales_end_at');
    var cfgEl = document.querySelector('[data-ticket-sales-start-max], [data-ticket-sales-end-max], [data-ticket-sales-max]');
    var startMinIso = cfgEl ? (cfgEl.getAttribute('data-ticket-sales-start-min') || '') : '';
    var startMaxIso = cfgEl ? (cfgEl.getAttribute('data-ticket-sales-start-max') || '') : '';
    var endMaxIso = cfgEl ? (cfgEl.getAttribute('data-ticket-sales-end-max') || '') : '';
    // Backward-compatible fallback if older attribute exists.
    var legacyMaxIso = cfgEl ? (cfgEl.getAttribute('data-ticket-sales-max') || '') : '';
    if (!startMaxIso && legacyMaxIso) startMaxIso = legacyMaxIso;
    if (!endMaxIso && legacyMaxIso) endMaxIso = legacyMaxIso;
    var startMin = startMinIso ? new Date(startMinIso) : null;
    var startMax = startMaxIso ? new Date(startMaxIso) : null;
    var endMax = endMaxIso ? new Date(endMaxIso) : null;
    var minMode = cfgEl ? (cfgEl.getAttribute('data-ticket-sales-min') || 'today') : 'today';

    function startOfToday() {
        var d = new Date();
        d.setHours(0, 0, 0, 0);
        return d;
    }

    function baseMinDate() {
        // For the "create ticket type" page opened from organizer registration tickets,
        // allow selecting any date up to event end (per UX request).
        if (minMode === 'none') return startMin || null;
        return startOfToday();
    }

    // Only apply constraints on the Ticket Type create/edit page.
    // (This partial is included only there.)
    if (typeof flatpickr === 'function') {
        var startFp = null;
        var endFp = null;

        if (startEl) {
            startFp = flatpickr(startEl, Object.assign({}, dtOpts, {
                minDate: baseMinDate(),
                maxDate: startMax || endMax || null,
                onChange: function () {
                    applyEndConstraints();
                },
            }));
        }

        if (endEl) {
            endFp = flatpickr(endEl, Object.assign({}, dtOpts, {
                minDate: baseMinDate(),
                maxDate: endMax || null,
                onChange: function () {
                    // nothing else
                },
            }));
        }

        function applyEndConstraints() {
            if (!endFp) return;
            var startSelected = startFp && startFp.selectedDates && startFp.selectedDates.length
                ? startFp.selectedDates[0]
                : null;
            endFp.set('minDate', startSelected || baseMinDate());
            if (endMax) endFp.set('maxDate', endMax);
            if (startEl && endEl && startEl.value && endEl.value && endEl.value < startEl.value) {
                try { endFp.clear(); } catch (e) {}
                endEl.value = '';
            }
        }

        applyEndConstraints();
    }
});
</script>
