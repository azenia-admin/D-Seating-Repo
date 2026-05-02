<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Checkout — {{ $order->event->name ?? 'Event' }}</title>
    @include('partials.vite-assets-safe', ['entries' => ['resources/css/app.css', 'resources/js/app.js']])
    @if (! $isFree && ($checkoutStripeEnabled ?? false))
        <script src="https://js.stripe.com/v3/"></script>
    @endif
</head>
<body class="public-flow-page">

<div class="mx-auto max-w-5xl px-4 py-8 sm:px-5 sm:py-10">

    {{-- Header --}}
    <header class="mb-8">
        <a href="{{ $checkoutBackUrl ?? route('public.event.show', ['slug' => $order->event->slug ?? '']) }}"
           class="public-flow-btn-secondary w-fit px-6 py-3.5">
            <span class="inline-flex items-center gap-2">
                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                </svg>
                {{ $checkoutBackLabel ?? 'Back to event' }}
            </span>
        </a>
        <div class="mt-5 flex flex-col gap-1 border-l-4 border-[var(--color-primary)] pl-4 sm:pl-5">
            <h1 class="public-flow-title">Complete your booking</h1>
            <p class="public-flow-subtitle">{{ $order->event->name ?? '' }}</p>
        </div>
    </header>

    {{-- PRD: 3-step checkout indicator --}}
    <div class="mb-6">
        <div id="checkout-stepper" class="flex flex-wrap items-center gap-2 text-sm">
            <div class="checkout-step-pill" data-step-pill="1">1 · Tickets & Seats</div>
            <div class="text-app-muted">→</div>
            <div class="checkout-step-pill" data-step-pill="2">2 · Attendee Details</div>
            <div class="text-app-muted">→</div>
            <div class="checkout-step-pill" data-step-pill="3">3 · Checkout</div>
        </div>
    </div>

    @php
        $checkoutStripeEnabled = (bool) ($checkoutStripeEnabled ?? false);
        $checkoutSquareEnabled = (bool) ($checkoutSquareEnabled ?? false);
        $canPayCardOnline = $checkoutStripeEnabled || $checkoutSquareEnabled;
        $offlineEnabledBanner = (bool) ($offlineEnabled ?? false);
        $offlineMethodsBanner = array_values(array_filter(array_map('strval', (array) ($offlineMethods ?? []))));
        $canPayOfflineBanner = $offlineEnabledBanner && count($offlineMethodsBanner) > 0;
    @endphp
    @if (! $isFree && ! $canPayCardOnline && ! $canPayOfflineBanner)
        <div class="mb-6 rounded-2xl border border-[var(--color-warning-border)] bg-[var(--color-warning-bg)] px-4 py-4 text-sm text-[var(--color-warning-text)] shadow-sm" role="alert">
            <p class="font-semibold">Online card payment isn’t available for this event right now, and offline payment isn’t offered either. Please check back later or contact the event.</p>
            @if (config('app.debug') && ! $checkoutStripeEnabled && ! ($stripePublishableConfigured ?? false))
                <p class="mt-3 border-t border-[var(--color-warning-border)] pt-3 text-[var(--color-warning-text)]/95">
                    Add platform <code class="rounded-md bg-white/60 px-1.5 py-0.5 text-xs font-mono">STRIPE_KEY</code> / <code class="rounded-md bg-white/60 px-1.5 py-0.5 text-xs font-mono">STRIPE_SECRET</code> for Stripe Connect, and <code class="rounded-md bg-white/60 px-1.5 py-0.5 text-xs font-mono">SQUARE_APP_ID</code> for Square.
                </p>
            @endif
        </div>
    @endif

    {{-- Checkout session expiry notice (hidden until expired) --}}
    <div id="hold-expired-notice"
         class="mb-6 hidden rounded-2xl border border-[var(--color-danger-border)] bg-[var(--color-danger-bg)] px-4 py-4 text-sm font-medium text-[var(--color-danger-text)] shadow-sm">
        This checkout session has expired. Your selection is no longer reserved—return to the event to try again.
        <a href="{{ $checkoutBackUrl ?? route('public.event.show', ['slug' => $order->event->slug ?? '']) }}"
           class="ml-1 font-semibold underline decoration-2 underline-offset-2 hover:opacity-90">
            Go back and reselect
        </a>
    </div>

    {{-- Hidden expires-at data element --}}
    <div id="expires-at" data-value="{{ e($expiresAt ?? '') }}" class="hidden"></div>

    @php
        $checkoutFmt = $checkoutEventFormat ?? (string) ($order->event->event_format ?? 'in_person');
        if ($checkoutFmt === '') {
            $checkoutFmt = 'in_person';
        }
    @endphp

    {{-- Two-column layout --}}
    <div class="grid grid-cols-1 gap-8 lg:grid-cols-5 lg:gap-10">

        {{-- LEFT: Buyer info + payment --}}
        <div class="lg:col-span-3">
            <form id="checkout-form" class="space-y-6" novalidate
                  @if ($checkoutFmt === 'hybrid' && ! ($orderUsesLineLevelAttendeeTypes ?? false))
                      x-data="{ attendeeType: null }"
                  @endif>
                @csrf

                @if ($checkoutFmt !== 'hybrid')
                    <input type="hidden" id="checkout_attendee_type" name="attendee_type"
                           value="{{ $checkoutFmt === 'virtual' ? 'virtual' : 'in_person' }}" />
                @endif

                <div class="checkout-step flex flex-col gap-5 sm:gap-6" id="step-1">
                @if ($checkoutFmt === 'hybrid' && ! ($orderUsesLineLevelAttendeeTypes ?? false))
                    <section class="public-flow-card p-6 sm:p-7">
                        <h2 class="mb-4 text-lg font-semibold text-app-ink">How will you attend? <span class="text-red-600">*</span></h2>
                        <p class="mb-4 text-sm text-app-muted">Choose before completing payment. In-person tickets require the seats already on this order.</p>
                        <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:gap-6">
                            <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-app-border bg-white px-4 py-3 has-[:checked]:border-[var(--color-primary)] has-[:checked]:ring-2 has-[:checked]:ring-[var(--color-primary)]/20">
                                <input type="radio" class="mt-1" name="attendee_type_radio" value="in_person" x-model="attendeeType" />
                                <span>
                                    <span class="block text-sm font-semibold text-app-ink">In person</span>
                                    <span class="mt-0.5 block text-xs text-app-muted">Use the seats held for this order.</span>
                                </span>
                            </label>
                            <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-app-border bg-white px-4 py-3 has-[:checked]:border-[var(--color-primary)] has-[:checked]:ring-2 has-[:checked]:ring-[var(--color-primary)]/20">
                                <input type="radio" class="mt-1" name="attendee_type_radio" value="virtual" x-model="attendeeType" />
                                <span>
                                    <span class="block text-sm font-semibold text-app-ink">Online</span>
                                    <span class="mt-0.5 block text-xs text-app-muted">Reserved seats cannot be used — general admission style only.</span>
                                </span>
                            </label>
                        </div>
                        <p id="err-attendee_type" class="mt-3 hidden text-xs text-red-600"></p>
                    </section>
                @endif

                    {{-- Step 1 should never feel empty; show the items on this order. --}}
                    <section class="public-flow-card p-6 sm:p-7">
                        <h2 class="mb-2 text-lg font-semibold text-app-ink">Your tickets</h2>
                        <p class="mb-5 text-sm text-app-muted">
                            Review what’s included before entering your details.
                        </p>

                        <div class="divide-y divide-[var(--color-border)]">
                            @foreach ($lines as $line)
                                @php
                                    $lineAtt = (string) ($line->attendee_type ?? '');
                                @endphp
                                <div class="flex items-start justify-between gap-4 py-3 text-sm first:pt-0">
                                    <div class="min-w-0">
                                        <p class="font-medium text-app-ink leading-snug">
                                            @if ($lineAtt === 'virtual')
                                                Online attendance
                                            @elseif ($line->seat)
                                                @include('public.partials.checkout-seat-line-title', ['line' => $line, 'seatLabels' => $seatLabels])
                                            @else
                                                General admission
                                            @endif
                                        </p>
                                        <p class="mt-0.5 text-xs text-app-muted">
                                            {{ $line->ticket_name_snapshot }}
                                        </p>
                                    </div>
                                    <span class="shrink-0 font-semibold tabular-nums text-app-ink">
                                        @if ($line->unit_price_cents === 0)
                                            Free
                                        @else
                                            ${{ number_format($line->unit_price_cents / 100, 2) }}
                                        @endif
                                    </span>
                                </div>
                            @endforeach
                        </div>

                        <div class="mt-6 flex items-center justify-end">
                            <button type="button" id="btn-next-1" class="public-flow-btn-primary px-5 py-3">
                                Next
                            </button>
                        </div>
                    </section>
                </div>

                {{-- Contact info --}}
                <div class="checkout-step flex flex-col gap-5 sm:gap-6" id="step-2">
                <section class="public-flow-card p-6 sm:p-7">
                    <h2 class="mb-5 text-lg font-semibold text-app-ink">Contact information</h2>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 sm:gap-5">
                        {{-- First name --}}
                        <div>
                            <label for="first_name" class="mb-1.5 block text-sm font-medium text-app-ink">
                                First name <span class="text-red-600">*</span>
                            </label>
                            <input type="text" id="first_name" name="first_name" autocomplete="given-name"
                                   class="public-flow-input"
                                   placeholder="Jane">
                            <p id="err-first_name" class="mt-1.5 hidden text-xs text-red-600"></p>
                        </div>

                        {{-- Last name --}}
                        <div>
                            <label for="last_name" class="mb-1.5 block text-sm font-medium text-app-ink">
                                Last name <span class="text-red-600">*</span>
                            </label>
                            <input type="text" id="last_name" name="last_name" autocomplete="family-name"
                                   class="public-flow-input"
                                   placeholder="Smith">
                            <p id="err-last_name" class="mt-1.5 hidden text-xs text-red-600"></p>
                        </div>

                        {{-- Email --}}
                        <div>
                            <label for="email" class="mb-1.5 block text-sm font-medium text-app-ink">
                                Email <span class="text-red-600">*</span>
                            </label>
                            <input type="email" id="email" name="email" autocomplete="email"
                                   class="public-flow-input"
                                   placeholder="jane@example.com">
                            <p id="err-email" class="mt-1.5 hidden text-xs text-red-600"></p>
                        </div>

                        {{-- Phone --}}
                        <div>
                            <label for="phone" class="mb-1.5 block text-sm font-medium text-app-ink">
                                Phone <span class="text-red-600">*</span>
                            </label>
                            <input type="tel" id="phone" name="phone" autocomplete="tel"
                                   class="public-flow-input"
                                   placeholder="+1 555 000 0000">
                            <p id="err-phone" class="mt-1.5 hidden text-xs text-red-600"></p>
                        </div>
                    </div>

                    <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2 sm:gap-5">
                        <div class="sm:col-span-2">
                            <label for="address_line1" class="mb-1.5 block text-sm font-medium text-app-ink">
                                Address <span class="text-red-600">*</span>
                            </label>
                            <input type="text" id="address_line1" name="address_line1" autocomplete="street-address"
                                   class="public-flow-input"
                                   placeholder="123 Main St">
                            <p id="err-address_line1" class="mt-1.5 hidden text-xs text-red-600"></p>
                        </div>
                        <div>
                            <label for="address_city" class="mb-1.5 block text-sm font-medium text-app-ink">
                                City <span class="text-red-600">*</span>
                            </label>
                            <input type="text" id="address_city" name="address_city" autocomplete="address-level2"
                                   class="public-flow-input"
                                   placeholder="New York">
                            <p id="err-address_city" class="mt-1.5 hidden text-xs text-red-600"></p>
                        </div>
                    </div>

                    {{-- Attendee details delivery (optional / additive) --}}
                    <div class="mt-5 rounded-xl border border-app-border bg-white px-4 py-4">
                        <div class="flex items-start justify-between gap-4">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-app-ink">Send registration details to my guests</p>
                                <p class="mt-1 text-xs text-app-muted">
                                    Turn this on to enter attendee details for each ticket. Otherwise we’ll send everything to the buyer email.
                                </p>
                            </div>
                            <label class="ed-switch">
                                <input type="hidden" name="send_to_guests" value="0" />
                                <input type="checkbox" id="send_to_guests" name="send_to_guests" value="1" />
                                <span class="ed-switch-ui" aria-hidden="true"></span>
                            </label>
                        </div>
                        <p id="err-send_to_guests" class="mt-3 hidden text-xs text-red-600"></p>
                    </div>
                </section>

                {{-- Attendee Details (optional / additive) --}}
                <section id="attendee-details-card" class="public-flow-card hidden p-6 sm:p-7">
                    <h2 class="mb-5 text-lg font-semibold text-app-ink">Attendee details</h2>
                    <p class="mb-5 text-sm text-app-muted">{{ __('Enter who each ticket is for. We’ll email each attendee their registration details. For online tickets, the organiser adds the join link after purchase and emails it when it’s ready.') }}</p>

                    <div class="space-y-6">
                        @foreach ($lines as $idx => $line)
                            @php $lineAttGuest = (string) ($line->attendee_type ?? ''); @endphp
                            <div class="rounded-2xl border border-app-border bg-white p-5">
                                <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="text-sm font-semibold text-app-ink">Ticket {{ $idx + 1 }}</p>
                                        <p class="mt-1 text-xs text-app-muted">
                                            {{ $line->ticket_name_snapshot }}
                                            @if ($lineAttGuest === 'virtual')
                                                · Online attendance
                                            @elseif ($line->seat)
                                                · {{ trim((string) ($line->seat_title_snapshot ?? '')) !== '' ? trim((string) $line->seat_title_snapshot) : ($seatLabels[$line->seat->id] ?? $line->seat->seat_ref) }}
                                            @endif
                                        </p>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 sm:gap-5">
                                    <div>
                                        <label class="mb-1.5 block text-sm font-medium text-app-ink">First name <span class="text-red-600">*</span></label>
                                        <input type="text" class="public-flow-input attendee-field" data-field="first_name" data-idx="{{ $idx }}" placeholder="Jane">
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-sm font-medium text-app-ink">Last name <span class="text-red-600">*</span></label>
                                        <input type="text" class="public-flow-input attendee-field" data-field="last_name" data-idx="{{ $idx }}" placeholder="Smith">
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="mb-1.5 block text-sm font-medium text-app-ink">Email <span class="text-red-600">*</span></label>
                                        <input type="email" class="public-flow-input attendee-field" data-field="email" data-idx="{{ $idx }}" placeholder="guest@example.com">
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="mb-1.5 block text-sm font-medium text-app-ink">Phone <span class="text-red-600">*</span></label>
                                        <input type="tel" class="public-flow-input attendee-field" data-field="phone" data-idx="{{ $idx }}" placeholder="+1 555 000 0000">
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="mb-1.5 block text-sm font-medium text-app-ink">Address <span class="text-red-600">*</span></label>
                                        <input type="text" class="public-flow-input attendee-field" data-field="address_line1" data-idx="{{ $idx }}" placeholder="123 Main St">
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-sm font-medium text-app-ink">City <span class="text-red-600">*</span></label>
                                        <input type="text" class="public-flow-input attendee-field" data-field="address_city" data-idx="{{ $idx }}" placeholder="New York">
                                    </div>
                                    <div>
                                        {{-- Country removed per PRD update --}}
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
                <div class="flex items-center justify-between gap-3 pt-1">
                    <button type="button" id="btn-back-2" class="public-flow-btn-secondary px-5 py-3">Back</button>
                    <button type="button" id="btn-next-2" class="public-flow-btn-primary px-5 py-3">Next</button>
                </div>
                </div>

                @if (!$isFree)
                {{-- Payment: flex column so card, pay CTA, and back row never visually merge --}}
                <div class="checkout-step flex flex-col gap-5 sm:gap-6" id="step-3">
                <section class="public-flow-card p-6 sm:p-7">
                    <h2 class="mb-5 text-lg font-semibold text-app-ink">Payment</h2>

                    @php
                        $offlineEnabled = (bool) ($offlineEnabled ?? false);
                        $offlineMethods = array_values(array_filter(array_map('strval', (array) ($offlineMethods ?? []))));
                        $canOffline = $offlineEnabled && count($offlineMethods) > 0;
                        $canStripe = (bool) ($checkoutStripeEnabled ?? false);
                        $canSquare = (bool) ($checkoutSquareEnabled ?? false);
                        $defaultOffline = in_array('cash', $offlineMethods, true) ? 'cash' : ($offlineMethods[0] ?? 'cash');
                        if ($canStripe) {
                            $defaultPaymentMethod = 'stripe';
                        } elseif ($canSquare) {
                            $defaultPaymentMethod = 'square';
                        } elseif ($canOffline) {
                            $defaultPaymentMethod = $defaultOffline;
                        } else {
                            $defaultPaymentMethod = 'stripe';
                        }
                    @endphp
                    <input type="hidden" id="payment_method" name="payment_method" value="{{ $defaultPaymentMethod }}" />

                    @if ($canStripe || $canSquare || $canOffline)
                        <div class="mb-5">
                            <div class="flex items-center justify-between gap-3">
                                <label class="block text-sm font-medium text-app-ink">
                                    Payment method
                                </label>
                                @if (! $canStripe && ! $canSquare && $canOffline)
                                    <span class="text-xs font-semibold text-app-muted">Card unavailable</span>
                                @endif
                            </div>

                            <div class="mt-2 inline-flex flex-wrap gap-1 rounded-xl border border-app-border bg-white p-1" role="tablist" aria-label="Payment method tabs">
                                @if ($canStripe)
                                <button
                                    type="button"
                                    id="pm-tab-stripe"
                                    class="px-4 py-2 text-sm font-semibold rounded-lg"
                                    data-pm-tab="stripe"
                                >Stripe</button>
                                @endif
                                @if ($canSquare)
                                <button
                                    type="button"
                                    id="pm-tab-square"
                                    class="px-4 py-2 text-sm font-semibold rounded-lg"
                                    data-pm-tab="square"
                                >Square</button>
                                @endif
                                <button
                                    type="button"
                                    id="pm-tab-offline"
                                    class="px-4 py-2 text-sm font-semibold rounded-lg"
                                    data-pm-tab="offline"
                                    @disabled(! $canOffline)
                                >Cash / Check</button>
                            </div>

                            <p class="mt-1.5 text-xs text-app-muted">
                                Choose card or cash/check if offered.
                            </p>
                        </div>
                    @endif

                    <div id="pm-panel-stripe" class="@if (! $canStripe) hidden @endif">
                        <label class="mb-2 block text-sm font-medium text-app-ink">
                            Card details (Stripe)
                        </label>
                        <div id="card-element"
                             class="rounded-xl border border-app-border bg-white px-3 py-3.5 text-sm shadow-sm transition-[box-shadow,border-color]
                                    focus-within:border-[var(--color-primary)] focus-within:ring-2 focus-within:ring-[var(--color-focus-ring)]">
                        </div>
                        <p id="err-card" class="mt-1.5 hidden text-xs text-red-600"></p>
                    </div>

                    <div id="pm-panel-square" class="@if (! $canSquare) hidden @endif">
                        <label class="mb-2 block text-sm font-medium text-app-ink">
                            Card details (Square)
                        </label>
                        <div id="square-card-container"
                             class="min-h-[52px] rounded-xl border border-app-border bg-white px-3 py-3.5 text-sm shadow-sm">
                        </div>
                        <p id="err-square-card" class="mt-1.5 hidden text-xs text-red-600"></p>
                    </div>

                    <div id="pm-panel-offline" class="hidden">
                        <div class="rounded-xl border border-app-border bg-[var(--color-accent-soft)] px-4 py-3 text-sm text-app-ink">
                            <div class="font-semibold" style="color: var(--color-primary);">Pay offline</div>
                            <div class="mt-1 text-sm text-app-muted">
                                Your seats will be reserved for a limited time. The organizer will mark your order as paid after receiving your payment.
                            </div>
                        </div>

                        @if ($canOffline && count($offlineMethods) > 1)
                            <div class="mt-4">
                                <label for="offline_method" class="mb-2 block text-sm font-medium text-app-ink">Offline method</label>
                                <select id="offline_method" class="public-flow-input">
                                    @if (in_array('cash', $offlineMethods, true))
                                        <option value="cash">Cash</option>
                                    @endif
                                    @if (in_array('check', $offlineMethods, true))
                                        <option value="check">Check</option>
                                    @endif
                                </select>
                            </div>
                        @elseif ($canOffline)
                            <input type="hidden" id="offline_method" value="{{ $defaultOffline }}" />
                        @endif
                    </div>
                </section>
                @endif

                {{-- Submit --}}
                <button type="submit" id="btn-submit"
                        @if (! $isFree && ! ($checkoutStripeEnabled ?? false) && ! ($checkoutSquareEnabled ?? false) && ! ($offlineEnabled && count($offlineMethods ?? []) > 0)) disabled @endif
                        class="public-flow-btn-primary flex w-full items-center justify-center gap-2">
                    @if ($isFree)
                        Complete registration
                    @else
                        Pay <span id="pay-amount">{{ '$' . number_format($totalCents / 100, 2) }}</span>
                    @endif
                </button>

                <p id="err-general" class="hidden text-center text-sm text-red-600"></p>
                <div class="flex items-center justify-between gap-3 pt-1">
                    <button type="button" id="btn-back-3" class="public-flow-btn-secondary w-full px-6 py-3.5">Back</button>
                </div>
                @if (! $isFree)
                </div>
                @endif
            </form>
        </div>

        {{-- RIGHT: Order summary --}}
        <div class="lg:col-span-2">
            <div class="public-flow-card public-flow-card-accent sticky top-6 p-6 shadow-md">
                <h2 class="text-lg font-semibold text-app-ink">Order summary</h2>

                {{-- Checkout session timer (seats stay available to others until payment completes) --}}
                <div class="mt-4 rounded-xl border border-[var(--color-warning-border)] bg-[var(--color-warning-bg)] px-3 py-2.5">
                    <p class="text-xs font-medium text-[var(--color-warning-text)]">
                        Complete checkout within
                        <span id="hold-timer" class="font-bold tabular-nums">{{ $holdMinutes }}:00</span>
                    </p>
                </div>

                {{-- Seat lines --}}
                <div class="mt-4 divide-y divide-[var(--color-border)]">
                    @foreach ($lines as $line)
                        @php
                            $lineAtt = (string) ($line->attendee_type ?? '');
                        @endphp
                        <div class="flex items-center justify-between gap-3 py-3 text-sm first:pt-0">
                            <div class="min-w-0">
                                <p class="font-medium text-app-ink leading-snug">
                                    @if ($lineAtt === 'virtual')
                                        Online attendance
                                    @elseif ($line->seat)
                                        @include('public.partials.checkout-seat-line-title', ['line' => $line, 'seatLabels' => $seatLabels])
                                    @else
                                        General admission
                                    @endif
                                </p>
                                <p class="text-xs text-app-muted">
                                    {{ $line->ticket_name_snapshot }}
                                </p>
                            </div>
                            <span class="shrink-0 font-semibold tabular-nums text-app-ink">
                                @if ($line->unit_price_cents === 0)
                                    Free
                                @else
                                    ${{ number_format($line->unit_price_cents / 100, 2) }}
                                @endif
                            </span>
                        </div>
                    @endforeach
                </div>

                {{-- Total --}}
                <div class="mt-4 border-t border-app-border pt-4 text-base font-semibold text-app-ink">
                    @php $feeCents = (int) ($feeCents ?? 0); @endphp
                    @php $subtotalCents = (int) ($subtotalCents ?? 0); @endphp
                    @php $discountCents = (int) ($discountCents ?? 0); @endphp

                    @if (! $isFree)
                        <div class="mt-1 rounded-xl border border-app-border bg-white/70 p-3">
                            <label for="discount_code" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-app-muted">
                                Enter discount code
                            </label>
                            <div class="flex gap-2">
                                <input id="discount_code" type="text" class="public-flow-input h-10 flex-1" placeholder="CODE" value="" />
                                <button type="button" id="btn-apply-discount" class="public-flow-btn-secondary h-10 px-4 text-sm">
                                    Apply
                                </button>
                            </div>
                            <p id="err-discount" class="mt-1.5 hidden text-xs text-red-600"></p>
                        </div>
                    @endif

                    <div class="mt-4 flex items-center justify-between text-sm font-medium text-app-muted">
                        <span>Subtotal</span>
                        <span id="sum-subtotal" class="tabular-nums">${{ number_format($subtotalCents / 100, 2) }}</span>
                    </div>
                    <div id="sum-discount-row" class="mb-2 mt-2 flex hidden items-center justify-between text-sm font-medium text-app-muted">
                        <span>Discount</span>
                        <span id="sum-discount" class="tabular-nums">-${{ number_format($discountCents / 100, 2) }}</span>
                    </div>
                    @if ($feeCents > 0)
                        <div class="mb-2 flex items-center justify-between text-sm font-medium text-app-muted">
                            <span>Fees</span>
                            <span id="sum-fees" class="tabular-nums">${{ number_format($feeCents / 100, 2) }}</span>
                        </div>
                    @endif
                    <div class="flex items-center justify-between">
                        <span>Total</span>
                        <span id="sum-total" class="tabular-nums text-lg">
                            @if ($totalCents === 0)
                                Free
                            @else
                                ${{ number_format($totalCents / 100, 2) }}
                            @endif
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@php
    $__checkoutPayload = [
        'isFree' => (bool) $isFree,
        'stripeKey' => $stripeKey,
        'stripePublishableConfigured' => (bool) $stripePublishableConfigured,
        'checkoutStripeEnabled' => (bool) ($checkoutStripeEnabled ?? false),
        'checkoutSquareEnabled' => (bool) ($checkoutSquareEnabled ?? false),
        'stripeConnectAccountId' => $stripeConnectAccountId ?? null,
        'squareAppId' => $squareAppId ?? '',
        'squareLocationId' => $squareLocationId ?? '',
        'squareEnvironment' => $squareEnvironment ?? 'production',
        'completeUrl' => route('checkout.complete', $order->id),
        'applyDiscountUrl' => route('checkout.discount.apply', $order->id),
        'expiresAt' => $expiresAt,
        'csrfToken' => csrf_token(),
        'holdMinutes' => (int) $holdMinutes,
        'eventFormat' => $checkoutFmt,
        'orderUsesLineLevelAttendeeTypes' => (bool) ($orderUsesLineLevelAttendeeTypes ?? false),
    ];
@endphp
{{-- Single-arg @json avoids Blade parse issues with multi-line array literals in @json([...]) --}}
<script>
    window.__checkout = @json($__checkoutPayload);
    window.__checkoutDraft = @json(is_array($draft ?? null) ? $draft : []);
</script>
<script>
(function () {
    'use strict';
    const cfg      = window.__checkout ?? {};
    // ── PRD 3-step flow (UI-only, no routing) ────────────────────────────────
    const steps = [1, 2, 3];
    const stepEls = {
        1: document.getElementById('step-1'),
        2: document.getElementById('step-2'),
        3: document.getElementById('step-3'),
    };
    const stepper = document.getElementById('checkout-stepper');
    const pills = stepper ? stepper.querySelectorAll('[data-step-pill]') : [];
    let currentStep = 1;

    function setPillActive(step) {
        pills.forEach((p) => {
            const n = Number(p.getAttribute('data-step-pill'));
            const active = n === step;
            p.classList.toggle('checkout-step-pill-active', active);
        });
    }

    function showStep(step) {
        currentStep = step;
        steps.forEach((s) => {
            const el = stepEls[s];
            if (!el) return;
            el.style.display = (s === step) ? '' : 'none';
        });
        setPillActive(step);
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    // Basic pill styling (additive)
    if (!document.getElementById('checkout-stepper-css')) {
        const st = document.createElement('style');
        st.id = 'checkout-stepper-css';
        st.textContent = `
            .checkout-step-pill{display:inline-flex;align-items:center;gap:.35rem;padding:.45rem .75rem;border-radius:999px;border:1px solid var(--color-border);background:#fff;color:var(--color-muted);font-weight:700}
            .checkout-step-pill-active{border-color:var(--color-primary);color:var(--color-primary);box-shadow:0 0 0 4px color-mix(in srgb, var(--color-primary) 18%, transparent)}
        `;
        document.head.appendChild(st);
    }

    function validateStep1() {
        let valid = true;
        if (cfg.eventFormat === 'hybrid' && !cfg.orderUsesLineLevelAttendeeTypes) {
            const at = getCheckoutAttendeeType();
            if (!at) {
                setFieldError('attendee_type', 'Please choose whether you will attend in person or online.');
                valid = false;
            } else {
                clearFieldError('attendee_type');
            }
        }
        return valid;
    }

    document.getElementById('btn-next-1')?.addEventListener('click', () => {
        if (cfg.attendeeDetailsUrl) {
            window.location.href = cfg.attendeeDetailsUrl;
            return;
        }
        if (!validateStep1()) return;
        showStep(2);
    });
    document.getElementById('btn-back-2')?.addEventListener('click', () => showStep(1));
    document.getElementById('btn-next-2')?.addEventListener('click', () => {
        if (!validateFields()) return;
        showStep(3);
    });
    document.getElementById('btn-back-3')?.addEventListener('click', () => showStep(2));

    // Step 1 uses the existing browser back link + summary; provide a local Next.
    // We don't add new markup for Next here to avoid layout churn; clicking pills can also navigate.
    pills.forEach((p) => {
        p.addEventListener('click', () => {
            const n = Number(p.getAttribute('data-step-pill')) || 1;
            if (n === 2 && cfg.attendeeDetailsUrl) {
                window.location.href = cfg.attendeeDetailsUrl;
                return;
            }
            if (n > currentStep) {
                if (currentStep <= 1 && !validateStep1()) return;
                if (n >= 3 && !validateFields()) return;
            }
            showStep(n);
        });
        p.style.cursor = 'pointer';
    });

    const form     = document.getElementById('checkout-form');
    const submitBtn = document.getElementById('btn-submit');
    const origText  = submitBtn?.textContent?.trim() ?? 'Submit';
    const errGeneral = document.getElementById('err-general');

    function fmtMoney(cents) {
        const v = Number(cents || 0);
        return `$${(v / 100).toFixed(2)}`;
    }

    function setDiscountError(msg) {
        const el = document.getElementById('err-discount');
        if (!el) return;
        if (!msg) {
            el.textContent = '';
            el.classList.add('hidden');
            return;
        }
        el.textContent = msg;
        el.classList.remove('hidden');
    }

    function updateSummaryTotals(payload) {
        const subtotal = Number(payload?.subtotal_cents ?? 0);
        const discount = Number(payload?.discount_cents ?? 0);
        const fee = Number(payload?.fee_cents ?? 0);
        const total = Number(payload?.total_cents ?? 0);

        const subEl = document.getElementById('sum-subtotal');
        const discRow = document.getElementById('sum-discount-row');
        const discEl = document.getElementById('sum-discount');
        const feeEl = document.getElementById('sum-fees');
        const totalEl = document.getElementById('sum-total');
        const payEl = document.getElementById('pay-amount');

        if (subEl) subEl.textContent = fmtMoney(subtotal);
        if (feeEl) feeEl.textContent = fmtMoney(fee);
        if (discEl) discEl.textContent = `-${fmtMoney(discount)}`;
        if (discRow) {
            if (discount > 0) discRow.classList.remove('hidden');
            else discRow.classList.add('hidden');
        }
        if (totalEl) totalEl.textContent = total === 0 ? 'Free' : fmtMoney(total);
        if (payEl) payEl.textContent = fmtMoney(total);
    }

    async function applyDiscountCode(code) {
        if (!cfg.applyDiscountUrl) return;
        setDiscountError('');
        const btnApply = document.getElementById('btn-apply-discount');
        if (btnApply) btnApply.disabled = true;
        try {
            const res = await fetch(cfg.applyDiscountUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': cfg.csrfToken,
                    Accept: 'application/json',
                },
                body: JSON.stringify({ code }),
            });

            const data = await res.json().catch(() => ({}));
            if (!res.ok) {
                setDiscountError(data?.message || 'Could not apply discount code.');
                return;
            }
            updateSummaryTotals(data);
        } finally {
            if (btnApply) btnApply.disabled = false;
        }
    }

    // Discount code apply UI (optional)
    const discountInput = document.getElementById('discount_code');
    const btnApply = document.getElementById('btn-apply-discount');
    btnApply?.addEventListener('click', async () => {
        const code = (discountInput?.value || '').toString().trim();
        await applyDiscountCode(code);
    });
    discountInput?.addEventListener('keydown', async (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            const code = (discountInput?.value || '').toString().trim();
            await applyDiscountCode(code);
        }
    });

    // ── Checkout session countdown ─────────────────────────────────────────────
    const expiresAt = (cfg.expiresAt != null && cfg.expiresAt !== '') ? new Date(cfg.expiresAt) : null;

    function tick() {
        if (!expiresAt) return;
        const diff = Math.max(0, Math.floor((expiresAt - Date.now()) / 1000));
        const m = Math.floor(diff / 60);
        const s = diff % 60;
        const timerEl = document.getElementById('hold-timer');
        if (timerEl) {
            timerEl.textContent = `${m}:${s.toString().padStart(2, '0')}`;
        }
        if (diff === 0) {
            clearInterval(timerInterval);
            document.getElementById('hold-expired-notice')?.classList.remove('hidden');
            form?.querySelectorAll('input, button, #card-element, #square-card-container').forEach(el => {
                if (el instanceof HTMLElement) el.setAttribute('disabled', 'true');
            });
        }
    }

    const timerInterval = setInterval(tick, 1000);
    tick();

    // ── Field validation helpers ──────────────────────────────────────────────
    function setFieldError(field, msg) {
        const input = document.getElementById(field);
        const err   = document.getElementById('err-' + field);
        if (input) {
            input.classList.add('public-flow-input-error');
        }
        if (err) {
            err.textContent = msg;
            err.classList.remove('hidden');
        }
    }

    function clearFieldError(field) {
        const input = document.getElementById(field);
        const err   = document.getElementById('err-' + field);
        if (input) {
            input.classList.remove('public-flow-input-error');
        }
        if (err) {
            err.textContent = '';
            err.classList.add('hidden');
        }
    }

    function setToggleError(msg) {
        const err = document.getElementById('err-send_to_guests');
        if (!err) return;
        err.textContent = msg;
        err.classList.remove('hidden');
    }

    function clearToggleError() {
        const err = document.getElementById('err-send_to_guests');
        if (!err) return;
        err.textContent = '';
        err.classList.add('hidden');
    }

    function getCheckoutAttendeeType() {
        const form = document.getElementById('checkout-form');
        if (cfg.eventFormat === 'hybrid' && window.Alpine && form) {
            try {
                const d = Alpine.$data(form);
                if (d && d.attendeeType) {
                    return d.attendeeType;
                }
            } catch (e) { /* noop */ }
            return '';
        }
        const hid = document.getElementById('checkout_attendee_type');
        return (hid && hid.value) ? hid.value : 'in_person';
    }

    // Clear errors on input
    ['first_name', 'last_name', 'email', 'phone', 'address_line1', 'address_city'].forEach(f => {
        document.getElementById(f)?.addEventListener('input', () => clearFieldError(f));
    });

    document.querySelectorAll('input[name="attendee_type_radio"]').forEach((el) => {
        el.addEventListener('change', () => clearFieldError('attendee_type'));
    });
    document.getElementById('send_to_guests')?.addEventListener('change', () => clearToggleError());

    function attendeeFieldEl(index, field) {
        return document.querySelector(`.attendee-field[data-idx="${index}"][data-field="${field}"]`);
    }

    function setAttendeeFieldError(index, field, msg) {
        const input = attendeeFieldEl(index, field);
        if (!input) return;
        input.classList.add('public-flow-input-error');
        const wrap = input.parentElement;
        if (!wrap) return;
        let err = wrap.querySelector('.attendee-err');
        if (!err) {
            err = document.createElement('p');
            err.className = 'attendee-err mt-1.5 text-xs text-red-600';
            wrap.appendChild(err);
        }
        err.textContent = msg;
    }

    function clearAttendeeFieldError(index, field) {
        const input = attendeeFieldEl(index, field);
        if (!input) return;
        input.classList.remove('public-flow-input-error');
        const wrap = input.parentElement;
        const err = wrap ? wrap.querySelector('.attendee-err') : null;
        if (err) err.remove();
    }

    function clearAllAttendeeErrors() {
        document.querySelectorAll('.attendee-field').forEach((input) => {
            input.classList.remove('public-flow-input-error');
        });
        document.querySelectorAll('.attendee-err').forEach((el) => el.remove());
    }

    document.querySelectorAll('.attendee-field').forEach((input) => {
        input.addEventListener('input', () => {
            const idx = Number(input.getAttribute('data-idx'));
            const field = input.getAttribute('data-field');
            if (!Number.isFinite(idx) || !field) return;
            clearAttendeeFieldError(idx, field);
        });
    });

    function validateFields() {
        let valid = true;
        clearAllAttendeeErrors();
        const firstName = document.getElementById('first_name')?.value?.trim() ?? '';
        const lastName  = document.getElementById('last_name')?.value?.trim() ?? '';
        const email     = document.getElementById('email')?.value?.trim() ?? '';
        const phone     = document.getElementById('phone')?.value?.trim() ?? '';
        const addr1     = document.getElementById('address_line1')?.value?.trim() ?? '';
        const city      = document.getElementById('address_city')?.value?.trim() ?? '';

        if (!firstName) { setFieldError('first_name', 'First name is required.'); valid = false; }
        else clearFieldError('first_name');

        if (!lastName) { setFieldError('last_name', 'Last name is required.'); valid = false; }
        else clearFieldError('last_name');

        if (!email || !email.includes('@')) { setFieldError('email', 'A valid email address is required.'); valid = false; }
        else clearFieldError('email');

        if (!phone) { setFieldError('phone', 'Phone is required.'); valid = false; }
        else clearFieldError('phone');

        if (!addr1) { setFieldError('address_line1', 'Address is required.'); valid = false; }
        else clearFieldError('address_line1');

        if (!city) { setFieldError('address_city', 'City is required.'); valid = false; }
        else clearFieldError('address_city');

        const sendToGuestsOn = !!document.getElementById('send_to_guests')?.checked;
        if (!sendToGuestsOn) {
            setToggleError('Enable "Send registration details to my guests" and fill attendee emails before checkout.');
            valid = false;
        } else {
            clearToggleError();
            const fields = document.querySelectorAll('.attendee-field');
            fields.forEach((el) => {
                const idx = Number(el.getAttribute('data-idx'));
                const field = el.getAttribute('data-field');
                const val = (el.value ?? '').toString().trim();
                if (!Number.isFinite(idx) || !field) return;

                if (!val) {
                    const label = field.replaceAll('_', ' ');
                    setAttendeeFieldError(idx, field, `${label.charAt(0).toUpperCase() + label.slice(1)} is required.`);
                    valid = false;
                    return;
                }
                if (field === 'email' && !val.includes('@')) {
                    setAttendeeFieldError(idx, field, 'A valid email address is required.');
                    valid = false;
                    return;
                }
                // address_country removed
            });
        }

        return valid;
    }

    function showGeneralError(msg) {
        if (errGeneral) {
            errGeneral.textContent = msg;
            errGeneral.classList.remove('hidden');
        }
    }

    function clearGeneralError() {
        if (errGeneral) {
            errGeneral.textContent = '';
            errGeneral.classList.add('hidden');
        }
    }

    function setLoading(loading) {
        if (!submitBtn) return;
        submitBtn.disabled = loading;
        submitBtn.textContent = loading
            ? (cfg.isFree ? 'Processing…' : 'Processing payment…')
            : origText;
    }

    const canStripe = !!cfg.checkoutStripeEnabled && cfg.stripeKey && String(cfg.stripeKey).trim() !== '';
    const canSquare = !!cfg.checkoutSquareEnabled && String(cfg.squareAppId || '').trim() !== '' && String(cfg.squareLocationId || '').trim() !== '';

    // ── Stripe setup (Connect: optional stripeAccount) ───────────────────────
    let stripe = null;
    let cardElement = null;

    if (!cfg.isFree && canStripe) {
        const stripeOpts = {};
        if (cfg.stripeConnectAccountId && String(cfg.stripeConnectAccountId).trim() !== '') {
            stripeOpts.stripeAccount = String(cfg.stripeConnectAccountId).trim();
        }
        stripe = Object.keys(stripeOpts).length ? Stripe(cfg.stripeKey, stripeOpts) : Stripe(cfg.stripeKey);
        const elements = stripe.elements();
        cardElement = elements.create('card', {
            style: {
                base: {
                    fontSize: '14px',
                    color: '#111827',
                    '::placeholder': { color: '#6b7280' },
                },
            },
        });
        cardElement.mount('#card-element');

        cardElement.on('change', (event) => {
            const err = document.getElementById('err-card');
            if (event.error) {
                if (err) { err.textContent = event.error.message; err.classList.remove('hidden'); }
            } else {
                if (err) { err.textContent = ''; err.classList.add('hidden'); }
            }
        });
    }

    let squareCard = null;
    let squareCardInitPromise = null;

    function loadSquareScript() {
        return new Promise((resolve, reject) => {
            if (window.Square) {
                resolve();
                return;
            }
            const sandbox = cfg.squareEnvironment === 'sandbox';
            const url = sandbox
                ? 'https://sandbox.web.squarecdn.com/v1/square.js'
                : 'https://web.squarecdn.com/v1/square.js';
            const s = document.createElement('script');
            s.src = url;
            s.async = true;
            s.onload = () => resolve();
            s.onerror = () => reject(new Error('Could not load Square checkout.'));
            document.head.appendChild(s);
        });
    }

    async function ensureSquareCard() {
        if (cfg.isFree || !canSquare) return null;
        if (squareCard) return squareCard;
        if (squareCardInitPromise) return squareCardInitPromise;
        squareCardInitPromise = (async () => {
            await loadSquareScript();
            if (!window.Square || typeof window.Square.payments !== 'function') {
                throw new Error('Square checkout is not available.');
            }
            const payments = window.Square.payments(String(cfg.squareAppId).trim(), String(cfg.squareLocationId).trim());
            squareCard = await payments.card();
            const mountEl = document.getElementById('square-card-container');
            if (!mountEl) throw new Error('Square container missing.');
            await squareCard.attach(mountEl);
            return squareCard;
        })();
        return squareCardInitPromise;
    }

    let checkoutSubmitting = false;

    function buildAttendeesPayload() {
        const enabled = !!document.getElementById('send_to_guests')?.checked;
        if (!enabled) return [];

        const rows = [];
        const fields = document.querySelectorAll('.attendee-field');
        fields.forEach((el) => {
            const idx = Number(el.getAttribute('data-idx'));
            const field = el.getAttribute('data-field');
            if (!Number.isFinite(idx) || !field) return;
            rows[idx] = rows[idx] || {};
            rows[idx][field] = (el.value ?? '').toString().trim();
        });
        return rows.filter(Boolean);
    }

    function buyerPayload() {
        const payload = {
            first_name: document.getElementById('first_name')?.value?.trim(),
            last_name:  document.getElementById('last_name')?.value?.trim(),
            email:      document.getElementById('email')?.value?.trim(),
            phone:      document.getElementById('phone')?.value?.trim(),
            address_line1: document.getElementById('address_line1')?.value?.trim(),
            address_city: document.getElementById('address_city')?.value?.trim(),
            send_to_guests: !!document.getElementById('send_to_guests')?.checked,
            attendees: buildAttendeesPayload(),
            payment_method: document.getElementById('payment_method')?.value || 'stripe',
        };
        if (cfg.eventFormat === 'hybrid' && !cfg.orderUsesLineLevelAttendeeTypes) {
            const t = getCheckoutAttendeeType();
            if (t) {
                payload.attendee_type = t;
            }
        }
        return payload;
    }

    async function postComplete(body) {
        return fetch(cfg.completeUrl, {
            method:  'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': cfg.csrfToken,
                Accept:         'application/json',
            },
            body: JSON.stringify(body),
        });
    }

    // ── Form submit (Stripe: PaymentMethod → PaymentIntent; 3DS via confirmCardPayment) ──
    form?.addEventListener('submit', async (e) => {
        e.preventDefault();
        clearGeneralError();

        if (checkoutSubmitting) return;
        // Must be on Step 3 to submit; otherwise advance safely (UI-only).
        if (currentStep !== 3) {
            if (currentStep === 1 && !validateStep1()) return;
            if (currentStep <= 2 && !validateFields()) {
                showStep(2);
                return;
            }
            showStep(3);
            return;
        }
        if (!validateFields()) return;

        checkoutSubmitting = true;
        setLoading(true);

        let paymentMethodId = null;
        let squareSourceId = null;
        const chosen = document.getElementById('payment_method')?.value || 'stripe';

        if (!cfg.isFree && chosen === 'stripe') {
            if (!stripe || !cardElement) {
                showGeneralError('Stripe is not available for this checkout.');
                setLoading(false);
                checkoutSubmitting = false;
                return;
            }
            const { paymentMethod, error } = await stripe.createPaymentMethod({
                type: 'card',
                card: cardElement,
                billing_details: {
                    name:  `${document.getElementById('first_name')?.value?.trim()} ${document.getElementById('last_name')?.value?.trim()}`,
                    email: document.getElementById('email')?.value?.trim(),
                },
            });

            if (error) {
                const cardErr = document.getElementById('err-card');
                if (cardErr) { cardErr.textContent = error.message; cardErr.classList.remove('hidden'); }
                setLoading(false);
                checkoutSubmitting = false;
                return;
            }
            paymentMethodId = paymentMethod.id;
        }

        if (!cfg.isFree && chosen === 'square') {
            try {
                await ensureSquareCard();
            } catch (e2) {
                showGeneralError(e2 && e2.message ? e2.message : 'Square is not available.');
                setLoading(false);
                checkoutSubmitting = false;
                return;
            }
            const tr = await squareCard.tokenize();
            if (tr.status !== 'OK') {
                const detail = tr.errors && tr.errors[0] && tr.errors[0].message ? tr.errors[0].message : 'Square could not read this card.';
                const sqErr = document.getElementById('err-square-card');
                if (sqErr) { sqErr.textContent = detail; sqErr.classList.remove('hidden'); }
                setLoading(false);
                checkoutSubmitting = false;
                return;
            }
            squareSourceId = tr.token;
        }

        try {
            const payBody = { ...buyerPayload() };
            if (chosen === 'stripe') payBody.stripe_payment_method = paymentMethodId;
            if (chosen === 'square') payBody.square_source_id = squareSourceId;
            let res = await postComplete(payBody);

            let data;
            try {
                data = await res.json();
            } catch (parseErr) {
                showGeneralError('Something went wrong. Please try again.');
                setLoading(false);
                checkoutSubmitting = false;
                return;
            }

            if (data.requires_action && data.payment_intent_client_secret && stripe && chosen === 'stripe') {
                const { error: confirmErr, paymentIntent } = await stripe.confirmCardPayment(
                    data.payment_intent_client_secret
                );
                if (confirmErr) {
                    showGeneralError(confirmErr.message || 'Authentication failed. Please try again.');
                    setLoading(false);
                    checkoutSubmitting = false;
                    return;
                }
                if (!paymentIntent || paymentIntent.status !== 'succeeded') {
                    showGeneralError('Payment could not be completed. Please try again.');
                    setLoading(false);
                    checkoutSubmitting = false;
                    return;
                }
                res = await postComplete({
                    ...buyerPayload(),
                    stripe_payment_intent_id: paymentIntent.id,
                });
                try {
                    data = await res.json();
                } catch (parseErr2) {
                    showGeneralError('Something went wrong. Please try again.');
                    setLoading(false);
                    checkoutSubmitting = false;
                    return;
                }
            }

            if (!res.ok) {
                if (data.errors && typeof data.errors === 'object') {
                    let firstErrorStep = 3;
                    Object.entries(data.errors).forEach(([field, messages]) => {
                        const msg = Array.isArray(messages) ? messages[0] : messages;
                        if (field === 'attendee_type') {
                            const err = document.getElementById('err-attendee_type');
                            if (err) {
                                err.textContent = msg;
                                err.classList.remove('hidden');
                            }
                            firstErrorStep = Math.min(firstErrorStep, 1);
                            return;
                        }
                        if (field === 'send_to_guests') {
                            setToggleError(String(msg));
                            firstErrorStep = Math.min(firstErrorStep, 2);
                            return;
                        }
                        const attendeeMatch = /^attendees\.(\d+)\.([a-zA-Z0-9_]+)$/.exec(field);
                        if (attendeeMatch) {
                            const idx = Number(attendeeMatch[1]);
                            const subField = attendeeMatch[2];
                            const sendToGuestsToggle = document.getElementById('send_to_guests');
                            const attendeeCard = document.getElementById('attendee-details-card');
                            if (sendToGuestsToggle instanceof HTMLInputElement) {
                                sendToGuestsToggle.checked = true;
                            }
                            if (attendeeCard) {
                                attendeeCard.classList.remove('hidden');
                            }
                            setAttendeeFieldError(idx, subField, String(msg));
                            firstErrorStep = Math.min(firstErrorStep, 2);
                            return;
                        }
                        setFieldError(field, String(msg));
                        firstErrorStep = Math.min(firstErrorStep, 2);
                    });
                    showStep(firstErrorStep);
                } else {
                    showGeneralError(data.message || 'Something went wrong. Please try again.');
                }
                setLoading(false);
                checkoutSubmitting = false;
                return;
            }

            if (data.confirmation_url) {
                window.location.href = data.confirmation_url;
                return;
            }

            showGeneralError('Something went wrong. Please try again.');
            setLoading(false);
            checkoutSubmitting = false;
        } catch (err) {
            showGeneralError('Network error. Please check your connection and try again.');
            setLoading(false);
            checkoutSubmitting = false;
        }
    });

    // Payment tabs (Stripe / Square / offline)
    const pmEl = document.getElementById('payment_method');
    const offlineMethodEl = document.getElementById('offline_method');
    const tabStripe = document.getElementById('pm-tab-stripe');
    const tabSquare = document.getElementById('pm-tab-square');
    const tabOffline = document.getElementById('pm-tab-offline');
    const panelStripe = document.getElementById('pm-panel-stripe');
    const panelSquare = document.getElementById('pm-panel-square');
    const panelOffline = document.getElementById('pm-panel-offline');

    function setTabVisuals(stripeOn, squareOn, offlineOn) {
        const activeCls = ['bg-app-primary', 'text-white', 'shadow-sm'];
        const inactiveCls = ['text-app-ink', 'hover:bg-[var(--color-accent-soft)]'];

        const apply = (btn, active) => {
            if (!btn) return;
            activeCls.forEach((c) => btn.classList.toggle(c, active));
            inactiveCls.forEach((c) => btn.classList.toggle(c, !active));
            btn.setAttribute('aria-selected', active ? 'true' : 'false');
        };

        apply(tabStripe, stripeOn);
        apply(tabSquare, squareOn);
        apply(tabOffline, offlineOn);
    }

    function syncPaymentUi() {
        const v = pmEl?.value || 'stripe';
        const isOffline = v === 'cash' || v === 'check';

        if (panelStripe) panelStripe.classList.toggle('hidden', v !== 'stripe');
        if (panelSquare) panelSquare.classList.toggle('hidden', v !== 'square');
        if (panelOffline) panelOffline.classList.toggle('hidden', !isOffline);

        setTabVisuals(v === 'stripe', v === 'square', isOffline);

        if (submitBtn && !cfg.isFree) {
            if (v === 'stripe') {
                submitBtn.disabled = !canStripe;
                const payEl = document.getElementById('pay-amount');
                if (payEl) submitBtn.innerHTML = `Pay <span id="pay-amount">${payEl.textContent || ''}</span>`;
            } else if (v === 'square') {
                submitBtn.disabled = !canSquare;
                const payEl = document.getElementById('pay-amount');
                if (payEl) submitBtn.innerHTML = `Pay <span id="pay-amount">${payEl.textContent || ''}</span>`;
            } else {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Complete booking (pay offline)';
            }
        }
    }

    function selectStripe() {
        if (!pmEl) return;
        pmEl.value = 'stripe';
        syncPaymentUi();
    }

    function selectSquare() {
        if (!pmEl) return;
        pmEl.value = 'square';
        syncPaymentUi();
        if (canSquare) {
            ensureSquareCard().catch((e3) => showGeneralError(e3 && e3.message ? e3.message : 'Square could not start.'));
        }
    }

    function selectOffline() {
        if (!pmEl) return;
        const v = (offlineMethodEl instanceof HTMLSelectElement || offlineMethodEl instanceof HTMLInputElement)
            ? (offlineMethodEl.value || 'cash')
            : 'cash';
        pmEl.value = v;
        syncPaymentUi();
    }

    tabStripe?.addEventListener('click', (e) => { e.preventDefault(); selectStripe(); });
    tabSquare?.addEventListener('click', (e) => { e.preventDefault(); selectSquare(); });
    tabOffline?.addEventListener('click', (e) => { e.preventDefault(); if (!tabOffline.disabled) selectOffline(); });
    offlineMethodEl?.addEventListener?.('change', selectOffline);

    if (pmEl) {
        const cur = pmEl.value;
        if (cur === 'cash' || cur === 'check') {
            selectOffline();
        } else if (cur === 'square' && canSquare) {
            syncPaymentUi();
            ensureSquareCard().catch(() => {});
        } else {
            syncPaymentUi();
        }
    }

    // ── Attendee details toggle ───────────────────────────────────────────────
    const sendToGuestsToggle = document.getElementById('send_to_guests');
    const attendeeCard = document.getElementById('attendee-details-card');
    function syncAttendeeCard() {
        if (!sendToGuestsToggle || !attendeeCard) return;
        const on = !!sendToGuestsToggle.checked;
        attendeeCard.classList.toggle('hidden', !on);
    }
    sendToGuestsToggle?.addEventListener('change', syncAttendeeCard);
    syncAttendeeCard();

    // Init step visibility (support routed wizard: /checkout/{order}?step=3)
    let initialStep = 1;
    try {
        const u = new URL(window.location.href);
        const s = Number(u.searchParams.get('step') || '1');
        if ([1, 2, 3].includes(s)) initialStep = s;
    } catch (e) {}
    showStep(initialStep);

    // Prefill from routed Attendee Details step (best-effort; doesn't change server validation).
    const draft = window.__checkoutDraft || {};
    function setVal(id, v) {
        const el = document.getElementById(id);
        if (!el || v == null) return;
        const str = String(v);
        if (str !== '' && !el.value) el.value = str;
    }
    ['first_name','last_name','email','phone','address_line1','address_city'].forEach((k) => setVal(k, draft[k]));
    if (draft.send_to_guests === true) {
        const tog = document.getElementById('send_to_guests');
        if (tog) tog.checked = true;
    }
    // Prefill attendee fields (the visual-only inputs that are serialized into payload)
    try {
        const rows = Array.isArray(draft.attendees) ? draft.attendees : [];
        document.querySelectorAll('.attendee-field').forEach((el) => {
            const idx = Number(el.getAttribute('data-idx'));
            const field = el.getAttribute('data-field');
            if (!Number.isFinite(idx) || !field) return;
            const row = rows[idx] || {};
            const v = row[field];
            if (v != null && String(v) !== '' && !el.value) el.value = String(v);
        });
    } catch (e) {}

}());
</script>

</body>
</html>
