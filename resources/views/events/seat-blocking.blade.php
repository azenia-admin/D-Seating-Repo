<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $event->name }} — Block seats</title>
    @include('partials.vite-assets-safe', ['entries' => ['resources/css/app.css', 'resources/js/public/seat-map-viewer.js']])
</head>
<body class="public-flow-page">

    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-5 sm:py-8">
        <header class="mb-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <a href="{{ route('events.dashboard', $event) }}" class="btn-ghost"> Back</a>
                <a href="{{ route('events.seat-design', $event) }}" class="btn-ghost">Seat design</a>
            </div>

            <div class="mt-4 flex flex-col gap-1 border-l-4 border-[var(--color-primary)] pl-4 sm:pl-5">
                <h1 class="public-flow-title text-lg sm:text-xl">Blocked seats</h1>
                <p class="public-flow-subtitle max-w-3xl text-sm">
                    Click an <strong>Available</strong> seat to block it (staff-only, wheelchair, production holds).
                    Click a <strong>Blocked</strong> seat to release it back to inventory.
                    Sold or reserved seats cannot be changed here.
                </p>
            </div>
        </header>

        <div id="seat-map-layout" class="flex min-w-0 flex-col gap-6 lg:flex-row lg:gap-8">

            <div
                id="seat-map-viewer-app"
                class="min-w-0 w-full flex-1"
                data-map-data-url="{{ $dataUrl }}"
                data-hide-pricing-panel="1"
                data-organizer-seat-block-mode="1"
                data-organizer-seat-block-toggle-url="{{ $toggleUrl }}"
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
                     class="public-flow-canvas h-[min(72vh,680px)]">
                </div>
                <p id="seat-map-empty"
                   class="hidden rounded-2xl border border-app-border bg-app-surface px-6 py-16 text-center text-sm text-app-muted shadow-sm">
                    No published seat map yet. Publish the layout from seat design first.
                </p>
                <p id="seat-map-error"
                   class="hidden rounded-2xl border border-[var(--color-danger-border)] bg-[var(--color-danger-bg)] px-6 py-8 text-center text-sm text-[var(--color-danger-text)] shadow-sm">
                </p>
            </div>

            <aside class="flex w-full shrink-0 flex-col gap-4 lg:w-[22rem]">
                <div class="public-flow-card public-flow-card-accent p-6">
                    <h2 class="text-base font-semibold text-app-ink">How it works</h2>
                    <ul class="mt-3 space-y-2 text-sm text-app-muted">
                        <li>- Only <strong class="text-app-ink">Available</strong> and <strong class="text-app-ink">Blocked</strong> seats can be toggled.</li>
                        <li>- Blocked seats show in gray and are not selectable in checkout.</li>
                        <li>- This does not change your seat layout; it only changes inventory status.</li>
                    </ul>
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

