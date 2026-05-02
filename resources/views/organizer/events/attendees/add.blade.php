@extends('layouts.organizer')

@section('title', 'Add Attendees')
@section('page_title', 'Add Attendees')
@section('page_subtitle', '')

@section('page_actions_before_back')
    <a href="{{ route('organizer.events.attendees.orders', ['event' => $event->id]) }}" class="btn-secondary">Back to orders</a>
    <span class="btn-secondary pointer-events-none cursor-not-allowed opacity-50" title="Coming soon" role="button" aria-disabled="true" tabindex="-1">Import</span>
@endsection

@section('content')
    <div class="reg-page">
        <div class="reg-main">
            <div class="att-subtitle">Manual registration</div>
            <p class="text-sm text-app-muted" style="margin:-0.35rem 0 1rem;">Creates a <strong>manual</strong> order (same list as online sales).</p>

            @php
                $addEventFormat = (string) ($event->event_format ?? 'in_person');
                if ($addEventFormat === '') {
                    $addEventFormat = 'in_person';
                }
                $isOnlineOnlyManual = ($addEventFormat === 'virtual')
                    || ($addEventFormat === 'hybrid' && ($hybridManualAttendance ?? null) === 'virtual');
            @endphp
            <div class="oam-form-section--callout" style="margin-bottom:1rem;">
                <p class="oam-form-section__title">How this form works</p>
                <p class="text-sm text-app-muted" style="margin:0;line-height:1.55;">
                    @if ($addEventFormat === 'in_person')
                        <strong>GA</strong> = quantity only. <strong>Assigned seating</strong> = choose seats in <strong>Seat selection</strong> (published map, one seat per ticket).
                    @elseif ($addEventFormat === 'virtual')
                        Online only, no seat map. Optional join link here or in <strong>Attendee Management</strong>.
                    @else
                        <strong>In person</strong>: GA or seated (map below when needed). <strong>Online</strong>: GA ticket types only, no map.
                    @endif
                </p>
            </div>

            <p id="manual-add-global-err" class="oam-alert oam-alert--error oam-field-msg--hidden" role="alert"></p>

            <form id="manual-add-form" method="POST" action="{{ route('organizer.events.attendees.add.store', ['event' => $event->id]) }}" class="reg-card oam-manual-form oam-form-stack"
                  @if (($event->event_format ?? null) === 'hybrid')
                      x-data="{
                          attendeeType: @js($hybridManualAttendance ?? 'in_person'),
                          clearSeats() {
                              const w = document.getElementById('manual-seat-inputs');
                              if (w) w.innerHTML = '';
                              const summary = document.getElementById('manual-seat-summary');
                              if (summary) summary.textContent = 'No seats selected yet.';
                              const err = document.getElementById('err-seat_ids');
                              if (err) {
                                  err.textContent = '';
                                  err.classList.add('oam-field-msg--hidden');
                              }
                          }
                      }"
                  @endif>
                @csrf

                @if (($event->event_format ?? null) === 'in_person')
                    <input type="hidden" name="attendee_type" value="in_person" />
                @elseif (($event->event_format ?? null) === 'virtual')
                    <input type="hidden" name="attendee_type" value="virtual" />
                @endif

                <div class="oam-form-section">
                    <h2 class="oam-form-section__title">Registration</h2>
                    <p class="oam-form-section__lead">Ticket type and quantity. Changing ticket type reloads the page.</p>

                @if (($event->event_format ?? null) === 'hybrid')
                    <div class="oam-field-block" style="margin-top:0;">
                        <label class="oam-field-label" for="manual-attendee-type">Attendance <span class="text-red-600">*</span></label>
                        <select
                            id="manual-attendee-type"
                            name="attendee_type"
                            class="oam-field-input"
                            style="max-width: 32rem; width: 100%;"
                            x-model="attendeeType"
                            x-on:change="
                                if (attendeeType === 'virtual') { clearSeats(); window.__manualClearSeatsForHybrid?.(); }
                                const base = @js(route('organizer.events.attendees.add', ['event' => $event->id]));
                                const u = new URL(base, window.location.origin);
                                u.searchParams.set('attendee_type', attendeeType);
                                const ttSel = document.getElementById('ticket_type_id');
                                if (ttSel && ttSel.value) {
                                    const opt = ttSel.options[ttSel.selectedIndex];
                                    const seated = opt && opt.getAttribute('data-seat-enabled') === '1';
                                    if (!(attendeeType === 'virtual' && seated)) {
                                        u.searchParams.set('ticket_type_id', ttSel.value);
                                    }
                                }
                                window.location.href = u.pathname + u.search;
                            "
                        >
                            <option value="in_person">In person</option>
                            <option value="virtual">Online</option>
                        </select>
                        <p id="err-attendee_type" class="oam-field-msg oam-field-msg--hidden" role="alert"></p>
                    </div>
                @endif

                    <div class="oam-field-block" style="margin-top:0;">
                        <label class="oam-field-label" for="ticket_type_id">Ticket type</label>
                        <select
                            id="ticket_type_id"
                            name="ticket_type_id"
                            class="oam-field-input"
                            style="max-width:32rem;"
                            @if (($event->event_format ?? null) === 'hybrid')
                                onchange="(function (sel) { const base = @js(route('organizer.events.attendees.add', ['event' => $event->id])); const p = new URLSearchParams(); if (sel.value) { p.set('ticket_type_id', sel.value); } const at = document.getElementById('manual-attendee-type'); if (at && at.value) { p.set('attendee_type', at.value); } window.location.href = p.toString() ? base + '?' + p.toString() : base; })(this)"
                            @else
                                onchange="window.location.href='{{ route('organizer.events.attendees.add', ['event' => $event->id]) }}?ticket_type_id=' + encodeURIComponent(this.value)"
                            @endif
                        >
                            <option value="">Select a ticket type…</option>
                            @foreach (($ticketTypes ?? []) as $tt)
                                <option
                                    value="{{ $tt->id }}"
                                    data-seat-enabled="{{ $tt->seat_enabled ? '1' : '0' }}"
                                    @selected(($selectedTicketType?->id ?? '') === $tt->id)
                                >
                                    {{ $tt->name }} — ${{ number_format(($tt->price_cents ?? 0) / 100, 2) }}
                                    @if ($tt->seat_enabled)
                                        (assigned seating)
                                    @else
                                        (general admission)
                                    @endif
                                </option>
                            @endforeach
                        </select>
                        @if ($selectedTicketType?->seat_enabled ?? false)
                            <p class="oam-field-help" style="margin-top:0.35rem;">
                                Use <strong>Seat selection</strong> below — <strong>published</strong> map (not the designer). @if (($event->event_format ?? null) === 'hybrid')Attendance must be <strong>In person</strong>. @endif <a href="#manual-seat-selection-section" class="font-semibold text-[var(--color-primary)] underline-offset-2 hover:underline">Go to seats</a>
                            </p>
                        @elseif ($selectedTicketType)
                            <p class="oam-field-help" style="margin-top:0.35rem;">GA: quantity only. For seats, enable <strong>seat selection</strong> on the ticket type and map seats in the planner.</p>
                        @endif
                        <p id="err-ticket_type_id" class="oam-field-msg oam-field-msg--hidden" role="alert"></p>
                    </div>

                    <div class="oam-field-block">
                        <label class="oam-field-label" for="qty">Quantity</label>
                        @if ($isOnlineOnlyManual)
                            <input type="hidden" name="qty" id="qty" value="1" autocomplete="off" />
                            <p class="oam-field-help" style="margin:0;">1 ticket per save for online registrations.</p>
                        @else
                            <input id="qty" class="oam-field-input" type="number" name="qty" min="1" max="50" value="{{ old('qty', 1) }}" style="max-width:10rem;" inputmode="numeric" autocomplete="off" />
                        @endif
                        <p id="err-qty" class="oam-field-msg oam-field-msg--hidden" role="alert"></p>
                    </div>
                </div>

                @php
                    $addFmtSeats = (string) ($event->event_format ?? 'in_person');
                    if ($addFmtSeats === '') {
                        $addFmtSeats = 'in_person';
                    }
                    $showSeatBlock = ($selectedTicketType?->seat_enabled ?? false) && $addFmtSeats !== 'virtual';
                    $showManualSeatSection = $addFmtSeats !== 'virtual'
                        && (! $selectedTicketType || $selectedTicketType->seat_enabled);
                    $unitPriceCents = (int) ($selectedTicketType?->price_cents ?? 0);
                @endphp
                @if ($showManualSeatSection)
                    <div
                        id="manual-seat-selection-section"
                        class="oam-form-section scroll-mt-4"
                        @if (($event->event_format ?? null) === 'hybrid')
                            x-show="attendeeType === 'in_person'"
                            x-cloak
                        @endif
                    >
                        <h2 class="oam-form-section__title">Seat selection</h2>
                        @if ($selectedTicketType?->seat_enabled ?? false)
                            <p class="oam-form-section__lead">One seat per ticket on the <strong>published</strong> map — <strong>{{ $selectedTicketType->name }}</strong>.</p>
                        @else
                            <p class="oam-form-section__lead">Choose an <strong>assigned seating</strong> ticket type above to open the map.</p>
                        @endif

                        @if ($showSeatBlock)
                            @php
                                $seatPickerUrlBase = route('organizer.events.attendees.seat-picker', ['event' => $event->id]);
                            @endphp
                            <div class="oam-field-block" style="margin-top:0;">
                                <div id="manual-seat-inputs" class="oam-form-stack" style="gap:0;">
                                    @foreach (array_values(array_filter((array) old('seat_ids', []))) as $sid)
                                        <input type="hidden" name="seat_ids[]" value="{{ $sid }}" />
                                    @endforeach
                                </div>
                                <p id="manual-seat-summary" class="oam-field-help" style="margin-top:0.35rem;">
                                    @if (count((array) old('seat_ids', [])) > 0)
                                        {{ count((array) old('seat_ids', [])) }} seat(s) from your last attempt — open the map to change.
                                    @else
                                        No seats selected yet.
                                    @endif
                                </p>
                                <button type="button" id="btn-open-seat-picker" class="reg-btn reg-btn-primary" style="margin-top:0.35rem;">
                                    Choose on seat map
                                </button>
                                <p id="err-seat_ids" class="oam-field-msg oam-field-msg--hidden" role="alert"></p>
                            </div>

                            <div
                                id="manual-seat-modal"
                                class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-3 sm:p-6"
                                role="dialog"
                                aria-modal="true"
                                aria-labelledby="manual-seat-modal-title"
                            >
                                <div class="relative flex max-h-[92vh] w-full max-w-6xl flex-col overflow-hidden rounded-2xl border border-app-border bg-app-surface shadow-xl">
                                    <div class="flex items-center justify-between gap-3 border-b border-app-border px-4 py-3 sm:px-5">
                                        <div id="manual-seat-modal-title" class="text-sm font-semibold text-app-ink">Seat map</div>
                                        <button type="button" id="btn-close-seat-picker" class="reg-btn reg-btn-ghost" aria-label="Close seat map">Close</button>
                                    </div>
                                    <iframe
                                        id="manual-seat-iframe"
                                        title="Seat map picker"
                                        class="min-h-[70vh] w-full flex-1 border-0 bg-white"
                                        src="about:blank"
                                    ></iframe>
                                </div>
                            </div>
                            <script>
                                (function () {
                                    const seatPickerBase = @json($seatPickerUrlBase);
                                    const modal = document.getElementById('manual-seat-modal');
                                    const iframe = document.getElementById('manual-seat-iframe');
                                    const openBtn = document.getElementById('btn-open-seat-picker');
                                    const closeBtn = document.getElementById('btn-close-seat-picker');
                                    const inputsWrap = document.getElementById('manual-seat-inputs');
                                    const summary = document.getElementById('manual-seat-summary');
                                    const ticketSel = document.getElementById('ticket_type_id');
                                    const qtyInput = document.getElementById('qty');

                                    function clearSeatSelection() {
                                        if (inputsWrap) inputsWrap.innerHTML = '';
                                        if (summary) summary.textContent = 'No seats selected yet.';
                                    }

                                    function openPicker() {
                                        const tt = ticketSel?.value || '';
                                        const qty = Math.max(1, Math.min(50, parseInt(String(qtyInput?.value || '1'), 10) || 1));
                                        if (!tt || !iframe) return;
                                        iframe.src = seatPickerBase + '?ticket_type_id=' + encodeURIComponent(tt) + '&qty=' + encodeURIComponent(String(qty));
                                        modal?.classList.remove('hidden');
                                        modal?.classList.add('flex');
                                        document.body.style.overflow = 'hidden';
                                    }

                                    function closePicker() {
                                        if (modal) {
                                            modal.classList.add('hidden');
                                            modal.classList.remove('flex');
                                        }
                                        document.body.style.overflow = '';
                                        if (iframe) iframe.src = 'about:blank';
                                    }

                                    openBtn?.addEventListener('click', openPicker);
                                    closeBtn?.addEventListener('click', closePicker);
                                    modal?.addEventListener('click', (e) => {
                                        if (e.target === modal) closePicker();
                                    });
                                    window.addEventListener('keydown', (e) => {
                                        if (e.key === 'Escape' && modal && !modal.classList.contains('hidden')) closePicker();
                                    });
                                    qtyInput?.addEventListener('change', clearSeatSelection);
                                    qtyInput?.addEventListener('input', clearSeatSelection);

                                    window.__manualClearSeatsForHybrid = function () {
                                        try {
                                            const f = document.getElementById('manual-add-form');
                                            if (!f || !window.Alpine) return;
                                            const st = Alpine.$data(f)?.attendeeType;
                                            if (st === 'virtual') {
                                                clearSeatSelection();
                                                closePicker();
                                            }
                                        } catch (e) { /* noop */ }
                                    };

                                    window.addEventListener('message', (event) => {
                                        if (event.origin !== window.location.origin) return;
                                        const d = event.data;
                                        if (!d || d.source !== 'seating-organizer-seat-picker' || !Array.isArray(d.seat_ids)) return;
                                        if (!inputsWrap || !summary) return;
                                        inputsWrap.innerHTML = '';
                                        d.seat_ids.forEach((id) => {
                                            const inp = document.createElement('input');
                                            inp.type = 'hidden';
                                            inp.name = 'seat_ids[]';
                                            inp.value = String(id);
                                            inputsWrap.appendChild(inp);
                                        });
                                        const labels = (Array.isArray(d.seats) ? d.seats : []).map((s) => s && s.label ? String(s.label) : '').filter(Boolean);
                                        summary.textContent = labels.length
                                            ? ('Selected: ' + labels.join(', '))
                                            : ('Selected ' + d.seat_ids.length + ' seat(s).');
                                        const err = document.getElementById('err-seat_ids');
                                        if (err) {
                                            err.textContent = '';
                                            err.classList.add('oam-field-msg--hidden');
                                        }
                                        openBtn?.classList.remove('oam-field-input--error');
                                        closePicker();
                                    });
                                })();
                            </script>
                        @endif
                    </div>
                @endif

                <div class="oam-form-section">
                    <h2 class="oam-form-section__title">Buyer / payer</h2>
                    <p class="oam-form-section__lead">Order contact. If per-ticket guest details are off, this person is the attendee for all tickets.</p>
                    <div class="oam-field-block" style="margin-top:0;">
                    <div class="oam-form-grid-2">
                        <div class="oam-field-block" style="margin-top:0;">
                            <label class="oam-field-label" for="buyer_first_name">First name</label>
                            <input id="buyer_first_name" class="oam-field-input" type="text" name="buyer_first_name" value="{{ old('buyer_first_name') }}" placeholder="First name" autocomplete="given-name" />
                            <p id="err-buyer_first_name" class="oam-field-msg oam-field-msg--hidden" role="alert"></p>
                        </div>
                        <div class="oam-field-block" style="margin-top:0;">
                            <label class="oam-field-label" for="buyer_last_name">Last name</label>
                            <input id="buyer_last_name" class="oam-field-input" type="text" name="buyer_last_name" value="{{ old('buyer_last_name') }}" placeholder="Last name" autocomplete="family-name" />
                            <p id="err-buyer_last_name" class="oam-field-msg oam-field-msg--hidden" role="alert"></p>
                        </div>
                    </div>
                    <div class="oam-field-block" style="margin-top:0;">
                        <label class="oam-field-label" for="buyer_email">Email</label>
                        <input id="buyer_email" class="oam-field-input" type="email" name="buyer_email" value="{{ old('buyer_email') }}" placeholder="Email" autocomplete="email" style="max-width:32rem;" />
                        <p id="err-buyer_email" class="oam-field-msg oam-field-msg--hidden" role="alert"></p>
                    </div>
                    <div class="oam-field-block" style="margin-top:0;">
                        <label class="oam-field-label" for="buyer_phone">Phone (optional)</label>
                        <input id="buyer_phone" class="oam-field-input" type="text" name="buyer_phone" value="{{ old('buyer_phone') }}" placeholder="Phone" autocomplete="tel" style="max-width:32rem;" />
                        <p id="err-buyer_phone" class="oam-field-msg oam-field-msg--hidden" role="alert"></p>
                    </div>
                    </div>
                </div>

                <div class="oam-form-section">
                    <h2 class="oam-form-section__title">Guests &amp; links</h2>
                    <p class="oam-form-section__lead">Optional per-ticket names or a join link.</p>
                    <label for="send_to_guests" id="oam-send-guests-card" class="oam-choice-card" style="margin-bottom:0.5rem;">
                        <input type="checkbox" id="send_to_guests" name="send_to_guests" value="1" class="oam-choice-card__input" @checked(old('send_to_guests')) />
                        <span class="oam-choice-card__body">
                            <span class="oam-choice-card__title">Enter attendee details per ticket</span>
                            <span class="oam-choice-card__desc">One name and email per ticket (optional address).</span>
                        </span>
                    </label>
                    <p id="err-attendees" class="oam-field-msg oam-field-msg--hidden" role="alert"></p>

                @if (($event->event_format ?? null) === 'virtual')
                    <div class="oam-field-block" style="margin-top:0.75rem;">
                        <label class="oam-field-label" for="virtual_link">Virtual join link (optional)</label>
                        <div class="oam-field-help" style="margin:0 0 0.25rem;">Optional; add later in Attendee Management if needed.</div>
                        <input id="virtual_link" class="oam-field-input" type="url" name="virtual_link" value="{{ old('virtual_link') }}" placeholder="https://..." style="max-width:36rem;" maxlength="500" />
                        <p id="err-virtual_link" class="oam-field-msg oam-field-msg--hidden" role="alert"></p>
                    </div>
                @elseif (($event->event_format ?? null) === 'hybrid')
                    <div class="oam-field-block" style="margin-top:0.75rem;" x-show="attendeeType === 'virtual'" x-cloak>
                        <label class="oam-field-label" for="virtual_link">Virtual join link (optional)</label>
                        <div class="oam-field-help" style="margin:0 0 0.25rem;">Optional for one ticket; otherwise add in Attendee Management.</div>
                        <input id="virtual_link" class="oam-field-input" type="url" name="virtual_link" value="{{ old('virtual_link') }}" placeholder="https://..." style="max-width:36rem;" maxlength="500" />
                        <p id="err-virtual_link" class="oam-field-msg oam-field-msg--hidden" role="alert"></p>
                    </div>
                @endif

                <div id="attendee-details" class="oam-field-block" style="display:none;margin-top:0.75rem;">
                    <div class="oam-field-label">Attendee details</div>
                    @php $qty = $isOnlineOnlyManual ? 1 : max(1, min(50, (int) old('qty', 1))); @endphp
                    <div class="oam-form-stack">
                        @for ($i = 0; $i < max(1, min(50, $qty)); $i++)
                            <div class="oam-att-card oam-form-stack">
                                <div class="oam-field-label">Ticket {{ $i + 1 }}</div>
                                <div class="oam-form-grid-2">
                                    <div class="oam-field-block" style="margin-top:0;">
                                        <label class="oam-field-label" for="att_{{ $i }}_fn">First name</label>
                                        <input id="att_{{ $i }}_fn" class="oam-field-input" type="text" name="attendees[{{ $i }}][first_name]" value="{{ old("attendees.$i.first_name") }}" placeholder="First name" autocomplete="given-name" />
                                        <p id="err-attendees_{{ $i }}_first_name" class="oam-field-msg oam-field-msg--hidden" role="alert"></p>
                                    </div>
                                    <div class="oam-field-block" style="margin-top:0;">
                                        <label class="oam-field-label" for="att_{{ $i }}_ln">Last name</label>
                                        <input id="att_{{ $i }}_ln" class="oam-field-input" type="text" name="attendees[{{ $i }}][last_name]" value="{{ old("attendees.$i.last_name") }}" placeholder="Last name" autocomplete="family-name" />
                                        <p id="err-attendees_{{ $i }}_last_name" class="oam-field-msg oam-field-msg--hidden" role="alert"></p>
                                    </div>
                                </div>
                                <div class="oam-form-grid-2">
                                    <div class="oam-field-block" style="margin-top:0;">
                                        <label class="oam-field-label" for="att_{{ $i }}_em">Email</label>
                                        <input id="att_{{ $i }}_em" class="oam-field-input" type="email" name="attendees[{{ $i }}][email]" value="{{ old("attendees.$i.email") }}" placeholder="Email" autocomplete="email" />
                                        <p id="err-attendees_{{ $i }}_email" class="oam-field-msg oam-field-msg--hidden" role="alert"></p>
                                    </div>
                                    <div class="oam-field-block" style="margin-top:0;">
                                        <label class="oam-field-label" for="att_{{ $i }}_ph">Phone (optional)</label>
                                        <input id="att_{{ $i }}_ph" class="oam-field-input" type="text" name="attendees[{{ $i }}][phone]" value="{{ old("attendees.$i.phone") }}" placeholder="Phone" autocomplete="tel" />
                                        <p id="err-attendees_{{ $i }}_phone" class="oam-field-msg oam-field-msg--hidden" role="alert"></p>
                                    </div>
                                </div>
                                <div class="oam-form-grid-2">
                                    <div class="oam-field-block" style="margin-top:0;">
                                        <label class="oam-field-label" for="att_{{ $i }}_a1">Address (optional)</label>
                                        <input id="att_{{ $i }}_a1" class="oam-field-input" type="text" name="attendees[{{ $i }}][address_line1]" value="{{ old("attendees.$i.address_line1") }}" placeholder="Address" />
                                    </div>
                                    <div class="oam-field-block" style="margin-top:0;">
                                        <label class="oam-field-label" for="att_{{ $i }}_city">City (optional)</label>
                                        <input id="att_{{ $i }}_city" class="oam-field-input" type="text" name="attendees[{{ $i }}][address_city]" value="{{ old("attendees.$i.address_city") }}" placeholder="City" />
                                    </div>
                                </div>
                            </div>
                        @endfor
                    </div>
                    <p class="oam-field-help" style="margin-top:0.5rem;">Set <strong>Quantity</strong> above first if you change ticket count.</p>
                </div>
                </div>

                <div class="oam-form-section">
                    <h2 class="oam-form-section__title">Payment &amp; settlement</h2>
                    <p class="oam-form-section__lead">Cash or check. Line total = price × quantity. Mark paid only if money is in.</p>
                    <div class="oam-pay-panel">
                        <div class="oam-field-block" style="margin-top:0;">
                            <label class="oam-field-label" for="payment_method">Payment method</label>
                            @php($paymentMethod = old('payment_method', 'cash'))
                            <select
                                name="payment_method"
                                id="payment_method"
                                class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-sm text-slate-800 focus:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-200"
                                style="max-width:10rem;"
                            >
                                <option value="cash" @selected($paymentMethod === 'cash')>Cash</option>
                                <option value="check" @selected($paymentMethod === 'check')>Check</option>
                            </select>
                        </div>
                        <div
                            id="oam-order-summary"
                            class="oam-pay-total"
                            data-unit-cents="{{ $unitPriceCents }}"
                            role="status"
                            aria-live="polite"
                        >
                            <div class="oam-pay-total__row">
                                <span>Line total (estimate)</span>
                                <strong id="oam-line-total">—</strong>
                            </div>
                            <p class="oam-pay-total__hint">Price × quantity for the selected ticket type.</p>
                        </div>
                        <div>
                            <label for="mark_paid" class="oam-choice-card" id="oam-mark-paid-card">
                                <input type="checkbox" id="mark_paid" name="mark_paid" value="1" class="oam-choice-card__input" @checked(old('mark_paid')) />
                                <span class="oam-choice-card__body">
                                    <span class="oam-choice-card__title">Mark as paid now</span>
                                    <span class="oam-choice-card__desc">Off = <strong>Pending payment</strong> (offline seat holds when seats are used). <strong>$0</strong> orders save as <strong>Free</strong>.</span>
                                </span>
                            </label>
                            <p id="err-mark_paid" class="oam-field-msg oam-field-msg--hidden" role="alert"></p>
                        </div>
                    </div>
                </div>

                <div class="oam-form-section">
                    <h2 class="oam-form-section__title">Internal note</h2>
                    <p class="oam-form-section__lead">Team only.</p>
                    <div class="oam-field-block" style="margin-top:0;">
                        <label class="oam-field-label" for="internal_notes">Note (optional)</label>
                        <textarea id="internal_notes" class="oam-field-input" name="internal_notes" rows="3" style="max-width:45rem;min-height:5.5rem;">{{ old('internal_notes') }}</textarea>
                    </div>
                </div>

                <div class="oam-manual-actions">
                    <a href="{{ route('organizer.events.attendees.orders', ['event' => $event->id]) }}" class="oam-btn-ghost-link oam-manual-actions__cancel">Cancel</a>
                    <button type="submit" id="manual-add-submit" class="att-registerBtn">Create registration</button>
                    <p class="oam-manual-actions__hint">Saves to <strong>Orders</strong>. Seated + in person: one seat per ticket.</p>
                </div>
            </form>
        </div>
    </div>

    <script>
        (function () {
            const toggle = document.getElementById('send_to_guests');
            const details = document.getElementById('attendee-details');
            function syncGuests() {
                if (!toggle || !details) return;
                details.style.display = toggle.checked ? '' : 'none';
            }
            toggle?.addEventListener('change', syncGuests);
            syncGuests();
        })();
    </script>
@endsection

@push('scripts')
    <script>
        (function () {
            const form = document.getElementById('manual-add-form');
            const submitBtn = document.getElementById('manual-add-submit');
            const globalErr = document.getElementById('manual-add-global-err');
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const submitBtnDefaultText = (submitBtn?.textContent || 'Create registration').trim() || 'Create registration';
            let manualAddSubmitting = false;

            function syncLineTotal() {
                const ticketSel = document.getElementById('ticket_type_id');
                const qtyEl = document.getElementById('qty');
                const out = document.getElementById('oam-line-total');
                const wrap = document.getElementById('oam-order-summary');
                if (!out || !wrap) return;
                if (!ticketSel || !String(ticketSel.value || '').trim()) {
                    out.textContent = '—';
                    return;
                }
                const unit = parseInt(String(wrap.getAttribute('data-unit-cents') || '0'), 10) || 0;
                const q = Math.max(1, Math.min(50, parseInt(String(qtyEl?.value || '1'), 10) || 1));
                const cents = unit * q;
                out.textContent = new Intl.NumberFormat(undefined, { style: 'currency', currency: 'USD' }).format(cents / 100);
            }

            function clearErrors() {
                if (globalErr) {
                    globalErr.textContent = '';
                    globalErr.classList.add('oam-field-msg--hidden');
                }
                document.querySelectorAll('[id^="err-"]').forEach((el) => {
                    el.textContent = '';
                    el.classList.add('oam-field-msg--hidden');
                });
                document.querySelectorAll('.oam-field-input').forEach((el) => el.classList.remove('oam-field-input--error'));
                document.getElementById('oam-mark-paid-card')?.classList.remove('oam-choice-card--error');
                document.getElementById('oam-send-guests-card')?.classList.remove('oam-choice-card--error');
            }

            function mapServerErrors(errors) {
                if (!errors || typeof errors !== 'object') {
                    return;
                }
                Object.keys(errors).forEach((k) => {
                    const msg = Array.isArray(errors[k]) ? errors[k][0] : String(errors[k]);
                    const errId = 'err-' + k.replace(/\./g, '_');
                    const el = document.getElementById(errId);
                    if (el) {
                        el.textContent = msg;
                        el.classList.remove('oam-field-msg--hidden');
                    }
                    let inp = null;
                    const m = k.match(/^attendees\.(\d+)\.(.+)$/);
                    if (m) {
                        inp = document.querySelector(`[name="attendees[${m[1]}][${m[2]}]"]`);
                    } else if (k === 'ticket_type_id') {
                        inp = document.getElementById('ticket_type_id');
                    } else if (k === 'qty') {
                        inp = document.getElementById('qty');
                    } else if (k.startsWith('buyer_')) {
                        inp = document.getElementById(k);
                    } else if (k === 'seat_ids' || k.startsWith('seat_ids.')) {
                        inp = document.getElementById('btn-open-seat-picker');
                    } else if (k === 'attendee_type') {
                        const el = document.getElementById('err-attendee_type');
                        if (el) {
                            el.textContent = msg;
                            el.classList.remove('oam-field-msg--hidden');
                        }
                        return;
                    } else if (k === 'mark_paid') {
                        document.getElementById('oam-mark-paid-card')?.classList.add('oam-choice-card--error');
                        inp = document.getElementById('mark_paid');
                    } else if (k === 'send_to_guests') {
                        document.getElementById('oam-send-guests-card')?.classList.add('oam-choice-card--error');
                        inp = document.getElementById('send_to_guests');
                    } else {
                        inp = document.querySelector(`[name="${k}"]`);
                    }
                    if (inp) {
                        inp.classList.add('oam-field-input--error');
                    }
                });
            }

            form?.addEventListener('submit', async (e) => {
                e.preventDefault();
                if (manualAddSubmitting || submitBtn?.disabled) {
                    return;
                }
                clearErrors();
                @if (($event->event_format ?? null) === 'hybrid')
                if (window.Alpine && form) {
                    try {
                        const d = Alpine.$data(form);
                        if (!d || !d.attendeeType) {
                            const err = document.getElementById('err-attendee_type');
                            if (err) {
                                err.textContent = 'Please choose in person or online.';
                                err.classList.remove('oam-field-msg--hidden');
                            }
                            window.showToast?.('Please choose how this attendee will participate.', 'error');
                            return;
                        }
                        const seatEnabled = @json((bool) ($selectedTicketType?->seat_enabled ?? false));
                        const skipSeats = d.attendeeType === 'virtual';
                        if (seatEnabled && !skipSeats) {
                            const fdProbe = new FormData(form);
                            let seatCount = 0;
                            for (const pair of fdProbe.entries()) {
                                if (pair[0] === 'seat_ids[]' && pair[1]) seatCount += 1;
                            }
                            const qty = Math.max(1, Math.min(50, parseInt(String(document.getElementById('qty')?.value || '1'), 10) || 1));
                            if (seatCount !== qty) {
                                const errS = document.getElementById('err-seat_ids');
                                if (errS) {
                                    errS.textContent = 'Select exactly ' + qty + ' seat(s) for this ticket type.';
                                    errS.classList.remove('oam-field-msg--hidden');
                                }
                                document.getElementById('btn-open-seat-picker')?.classList.add('oam-field-input--error');
                                window.showToast?.('Seat selection is required for in-person seating tickets.', 'error');
                                return;
                            }
                        }
                    } catch (err) { /* noop */ }
                }
                @elseif (($event->event_format ?? 'in_person') === 'in_person' && ($selectedTicketType?->seat_enabled ?? false))
                {
                    const fdProbe = new FormData(form);
                    let seatCount = 0;
                    for (const pair of fdProbe.entries()) {
                        if (pair[0] === 'seat_ids[]' && pair[1]) seatCount += 1;
                    }
                    const qty = Math.max(1, Math.min(50, parseInt(String(document.getElementById('qty')?.value || '1'), 10) || 1));
                    if (seatCount !== qty) {
                        const errS = document.getElementById('err-seat_ids');
                        if (errS) {
                            errS.textContent = 'Select exactly ' + qty + ' seat(s) on the published map.';
                            errS.classList.remove('oam-field-msg--hidden');
                        }
                        document.getElementById('btn-open-seat-picker')?.classList.add('oam-field-input--error');
                        window.showToast?.('In-person seated tickets require one seat per ticket.', 'error');
                        return;
                    }
                }
                @endif
                if (!submitBtn) {
                    return;
                }
                manualAddSubmitting = true;
                submitBtn.disabled = true;
                submitBtn.setAttribute('aria-busy', 'true');
                submitBtn.textContent = 'Processing…';
                try {
                    const fd = new FormData(form);
                    const markPaidCb = form.querySelector('input[name="mark_paid"][type="checkbox"]');
                    fd.delete('mark_paid');
                    fd.append('mark_paid', markPaidCb && markPaidCb.checked ? '1' : '0');
                    const sendGuestsCb = form.querySelector('input[name="send_to_guests"][type="checkbox"]');
                    fd.delete('send_to_guests');
                    fd.append('send_to_guests', sendGuestsCb && sendGuestsCb.checked ? '1' : '0');
                    const res = await fetch(form.action, {
                        method: 'POST',
                        headers: {
                            Accept: 'application/json',
                            'X-CSRF-TOKEN': csrf,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: fd,
                    });
                    const data = await res.json().catch(() => ({}));
                    if (res.status === 422 && data.errors) {
                        mapServerErrors(data.errors);
                        const first = Object.values(data.errors).flat()[0];
                        if (first && globalErr) {
                            globalErr.textContent = first;
                            globalErr.classList.remove('oam-field-msg--hidden');
                        }
                        window.showToast?.(data.message || 'Please fix the highlighted fields.', 'error');
                        return;
                    }
                    if (!res.ok) {
                        window.showToast?.(data.message || 'Could not register.', 'error');
                        return;
                    }
                    window.showToast?.(data.message || 'Attendees registered.', 'success');
                    if (data.redirect_url) {
                        window.location.href = data.redirect_url;
                    }
                } catch (err) {
                    window.showToast?.('Network error. Please try again.', 'error');
                } finally {
                    manualAddSubmitting = false;
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.removeAttribute('aria-busy');
                        submitBtn.textContent = submitBtnDefaultText;
                    }
                }
            });

            form?.querySelectorAll('.oam-field-input, input[type="checkbox"], #btn-open-seat-picker').forEach((el) => {
                el.addEventListener('input', () => el.classList.remove('oam-field-input--error'));
                el.addEventListener('change', () => el.classList.remove('oam-field-input--error'));
                el.addEventListener('click', () => el.classList.remove('oam-field-input--error'));
            });
            form?.querySelectorAll('.oam-choice-card__input').forEach((el) => {
                el.addEventListener('change', () => {
                    el.closest('.oam-choice-card')?.classList.remove('oam-choice-card--error');
                });
            });
            document.getElementById('qty')?.addEventListener('input', syncLineTotal);
            document.getElementById('qty')?.addEventListener('change', syncLineTotal);
            syncLineTotal();
        })();
    </script>
@endpush
