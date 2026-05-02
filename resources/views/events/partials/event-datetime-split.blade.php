@props([
    'name' => 'starts_at',
    'label' => 'Event Starts',
    'value' => '',
    'variant' => 'wizard',
    'required' => false,
])

@php
    $lblClass = $variant === 'organizer' ? 'ed-label' : 'form-label';
    $inpClass = $variant === 'organizer' ? 'ed-input' : 'input';
    $selClass = $variant === 'organizer' ? 'ed-select' : 'select';

    $parts = ['date' => '', 'h' => '09', 'm' => '00', 'ampm' => 'AM'];
    $raw = $value;
    if ($raw !== null && $raw !== '') {
        try {
            $dt = \Carbon\Carbon::parse($raw);
            $parts['date'] = $dt->format('d/m/Y');
            $h24 = (int) $dt->format('G');
            $parts['m'] = $dt->format('i');
            $parts['ampm'] = $h24 >= 12 ? 'PM' : 'AM';
            $h12 = $h24 % 12;
            if ($h12 === 0) {
                $h12 = 12;
            }
            $parts['h'] = str_pad((string) $h12, 2, '0', STR_PAD_LEFT);
        } catch (\Throwable $e) {
            $parts = ['date' => '', 'h' => '09', 'm' => '00', 'ampm' => 'AM'];
        }
    }
@endphp

@once('event-datetime-split-lib')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
@endonce

<div class="event-datetime-split" data-event-datetime-split="{{ $name }}">
    <label class="{{ $lblClass }}" for="{{ $name }}_dt_date">{{ $label }}@if ($required) @if ($variant === 'organizer') <span class="ed-required" aria-hidden="true">*</span> @else <span class="text-red-600" aria-hidden="true">*</span> @endif @endif</label>
    <input type="hidden" id="{{ $name }}" name="{{ $name }}" value="{{ $raw }}" autocomplete="off" />
    <div class="event-datetime-row">
        <div class="event-datetime-date-wrap min-w-0 flex-1">
            <input
                type="text"
                id="{{ $name }}_dt_date"
                class="{{ $inpClass }} event-dt-date w-full"
                value="{{ $parts['date'] }}"
                placeholder="DD/MM/YYYY"
                inputmode="numeric"
                autocomplete="off"
            />
        </div>
        <div class="event-datetime-time" aria-label="Time">
            <input
                type="text"
                class="{{ $inpClass }} event-dt-hour"
                value="{{ $parts['h'] }}"
                maxlength="2"
                placeholder="HH"
                inputmode="numeric"
                autocomplete="off"
            />
            <span class="event-datetime-colon" aria-hidden="true">:</span>
            <input
                type="text"
                class="{{ $inpClass }} event-dt-min"
                value="{{ $parts['m'] }}"
                maxlength="2"
                placeholder="MM"
                inputmode="numeric"
                autocomplete="off"
            />
        </div>
        <select class="{{ $selClass }} event-dt-ampm shrink-0" aria-label="AM or PM">
            <option value="AM" @selected($parts['ampm'] === 'AM')>AM</option>
            <option value="PM" @selected($parts['ampm'] === 'PM')>PM</option>
        </select>
    </div>
</div>

@once('event-datetime-split-boot')
    <script>
    (function () {
        function pad2(n) {
            var x = parseInt(n, 10);
            if (isNaN(x)) return '00';
            return String(x).padStart(2, '0');
        }

        function clampMin(s) {
            var x = parseInt(String(s).replace(/\D/g, ''), 10);
            if (isNaN(x)) return '00';
            return String(Math.min(59, Math.max(0, x))).padStart(2, '0');
        }

        function padHour12(n) {
            var x = parseInt(String(n).replace(/\D/g, ''), 10);
            if (isNaN(x)) return '';
            x = Math.min(12, Math.max(1, x));
            return String(x).padStart(2, '0');
        }

        function twelveTo24(hStr, ampm) {
            var h = parseInt(String(hStr).replace(/\D/g, ''), 10);
            if (isNaN(h) || h < 1 || h > 12) return null;
            if (ampm === 'AM') return h === 12 ? 0 : h;
            return h === 12 ? 12 : h + 12;
        }

        function emitDatetimeSynced(hidden, fieldName) {
            if (!hidden) return;
            try {
                hidden.dispatchEvent(new CustomEvent('event-datetime-synced', { bubbles: true, detail: { field: fieldName } }));
            } catch (e) {}
        }

        function syncHidden(wrap) {
            var field = wrap.getAttribute('data-event-datetime-split');
            var hidden = wrap.querySelector('input[type="hidden"][name="' + field + '"]');
            var dateInp = wrap.querySelector('.event-dt-date');
            var hourEl = wrap.querySelector('.event-dt-hour');
            var minEl = wrap.querySelector('.event-dt-min');
            var ampmEl = wrap.querySelector('.event-dt-ampm');
            if (!hidden || !dateInp || !hourEl || !minEl || !ampmEl) return;

            var fp = dateInp._flatpickr;
            if (!fp || !fp.selectedDates || !fp.selectedDates.length) {
                hidden.value = '';
                emitDatetimeSynced(hidden, field);
                return;
            }
            var d = fp.selectedDates[0];
            var h24 = twelveTo24(hourEl.value, ampmEl.value);
            var mi = parseInt(String(minEl.value).replace(/\D/g, ''), 10);
            if (h24 === null || isNaN(mi)) {
                hidden.value = '';
                emitDatetimeSynced(hidden, field);
                return;
            }
            mi = Math.min(59, Math.max(0, mi));
            var y = d.getFullYear();
            var mo = pad2(d.getMonth() + 1);
            var day = pad2(d.getDate());
            hidden.value =
                y +
                '-' +
                mo +
                '-' +
                day +
                'T' +
                pad2(h24) +
                ':' +
                pad2(mi);

            emitDatetimeSynced(hidden, field);

            if (typeof window.validateWizardStep3Dates === 'function') {
                window.validateWizardStep3Dates();
            }
            if (typeof window.validateOrganizerEventDates === 'function') {
                window.validateOrganizerEventDates();
            }
        }

        function bindWrap(wrap) {
            var dateInp = wrap.querySelector('.event-dt-date');
            var hourEl = wrap.querySelector('.event-dt-hour');
            var minEl = wrap.querySelector('.event-dt-min');
            var ampmEl = wrap.querySelector('.event-dt-ampm');
            if (!dateInp || typeof flatpickr === 'undefined') return;

            var fp = flatpickr(dateInp, {
                dateFormat: 'd/m/Y',
                allowInput: true,
                clickOpens: true,
                onChange: function () {
                    syncHidden(wrap);
                },
            });

            function onTimeChange() {
                minEl.value = clampMin(minEl.value);
                var he = padHour12(hourEl.value);
                if (he !== '') hourEl.value = he;
                syncHidden(wrap);
            }

            ['input', 'change', 'blur'].forEach(function (ev) {
                hourEl.addEventListener(ev, onTimeChange);
                minEl.addEventListener(ev, onTimeChange);
            });
            ampmEl.addEventListener('change', function () {
                syncHidden(wrap);
            });

            syncHidden(wrap);
        }

        function boot() {
            if (typeof flatpickr === 'undefined') return;
            document.querySelectorAll('[data-event-datetime-split]').forEach(bindWrap);
        }

        window.syncEventDatetimeHiddenFields = function () {
            document.querySelectorAll('[data-event-datetime-split]').forEach(syncHidden);
        };

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', boot);
        } else {
            boot();
        }
    })();
    </script>
@endonce
