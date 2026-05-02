<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $event->name }} — {{ __('Select Seats') }}</title>
    @include('partials.vite-assets-safe', ['entries' => ['resources/css/app.css', 'resources/js/public/seat-map-viewer.js']])
</head>
<body class="public-flow-page">

    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-5 sm:py-10">
        {{-- Page header --}}
        <header class="mb-8">
            <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-sm">
                <a href="{{ $seatMapBackUrl ?? route('public.event.show', ['slug' => $event->slug]) }}" class="public-flow-link">
                    <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                    </svg>
                    {{ $seatMapBackLabel ?? 'Event details' }}
                </a>
                <span class="hidden text-[var(--color-border)] sm:inline" aria-hidden="true">|</span>
                <a href="{{ route('public.events.index') }}" class="public-flow-link">
                    All events
                </a>
            </div>
            <div class="mt-5 flex flex-col gap-1 border-l-4 border-[var(--color-primary)] pl-4 sm:pl-5">
                <h1 class="public-flow-title">{{ $event->name }}</h1>
                <p class="public-flow-subtitle max-w-2xl">
                    Click or tap available seats to select them, then proceed to checkout.
                    Scroll to zoom; hold
                    <kbd class="rounded-md border border-app-border bg-[var(--color-accent-soft)] px-1.5 py-0.5 text-xs font-medium text-app-ink shadow-sm">Shift</kbd>
                    and drag to pan the map.
                </p>
            </div>
        </header>

        {{-- Two-column layout: canvas + selection panel --}}
        <div id="seat-map-layout" class="flex min-w-0 flex-col gap-6 lg:flex-row lg:gap-8">

            {{-- Seat map canvas --}}
            <div
                id="seat-map-viewer-app"
                class="min-w-0 w-full flex-1"
                data-map-data-url="{{ $dataUrl }}"
                data-checkout-url="{{ $checkoutUrl }}"
                data-hold-attendee-type="{{ $seatMapHoldAttendeeType ?? 'in_person' }}"
            >
                <div id="seat-map-loading" class="mb-3 flex items-center justify-center gap-2 rounded-xl border border-app-border bg-app-surface px-4 py-3 text-sm font-medium text-app-muted">
                    <svg class="h-4 w-4 animate-spin text-app-primary" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".25" stroke-width="3"></circle>
                        <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"></path>
                    </svg>
                    Loading seat map...
                </div>
                <div class="mb-3 flex justify-end">
                    <button
                        id="btn-reset-zoom"
                        type="button"
                        class="inline-flex items-center rounded-lg border border-app-border bg-app-surface px-3 py-2 text-xs font-semibold text-app-ink hover:bg-[var(--color-accent-soft)]"
                    >
                        Reset zoom
                    </button>
                </div>
                <div id="seat-map-canvas"
                     class="public-flow-canvas h-[min(70vh,640px)]">
                </div>
                <p id="seat-map-empty"
                   class="hidden rounded-2xl border border-app-border bg-app-surface px-6 py-16 text-center text-sm text-app-muted shadow-sm">
                    {{ __('No published seat map yet. The organizer must save and publish the layout first.') }}
                </p>
                <p id="seat-map-error"
                   class="hidden rounded-2xl border border-[var(--color-danger-border)] bg-[var(--color-danger-bg)] px-6 py-8 text-center text-sm text-[var(--color-danger-text)] shadow-sm">
                </p>
            </div>

            {{-- Selection panel --}}
            <aside id="seat-selection-panel" class="flex w-full shrink-0 flex-col gap-4 lg:w-[22rem]">

                {{-- GA tickets (optional, if event has GA ticket types) --}}
                <div id="ga-ticket-panel" class="public-flow-card p-6 hidden">
                    <h2 class="text-base font-semibold text-app-ink">General admission</h2>
                    <p class="mt-0.5 text-xs text-app-muted">Choose quantities, then proceed to checkout.</p>
                    <div id="ga-ticket-list" class="mt-4 space-y-3"></div>
                </div>

                {{-- Selected seats --}}
                <div class="public-flow-card public-flow-card-accent p-6">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h2 class="text-base font-semibold text-app-ink">Your selection</h2>
                            <p class="mt-0.5 text-xs text-app-muted">Chosen seats appear below.</p>
                        </div>
                        <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[var(--color-accent-soft)] text-app-primary" aria-hidden="true">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"/>
                            </svg>
                        </span>
                    </div>

                    <p id="panel-empty-msg" class="mt-4 text-sm text-app-muted">
                        Tap a seat on the map to select it. Zoom in if seats look small.
                    </p>

                    <ul id="selected-seats-list" class="mt-4 hidden space-y-0 divide-y divide-[var(--color-border)]">
                    </ul>

                    <div id="panel-total" class="mt-4 hidden border-t border-app-border pt-4">
                        <div class="flex items-center justify-between text-sm font-semibold text-app-ink">
                            <span>Total</span>
                            <span id="total-price" class="tabular-nums text-lg">$0.00</span>
                        </div>
                    </div>

                    <div id="hold-expired-notice" class="mt-4 hidden rounded-xl border border-[var(--color-danger-border)] bg-[var(--color-danger-bg)] px-4 py-3 text-sm text-[var(--color-danger-text)]">
                        Your seat hold has expired. Please reselect your seats.
                    </div>

                    <button id="btn-checkout"
                            type="button"
                            disabled
                            class="public-flow-btn-primary-sm mt-5 w-full">
                        Proceed to checkout
                    </button>
                </div>

            </aside>
        </div>
    </div>

    <x-admin.toast-stack />

    <div id="seat-tooltip"
         class="public-flow-tooltip hidden"
         style="transform: translate(12px, -50%);"
         role="tooltip">
    </div>

</body>
</html>
