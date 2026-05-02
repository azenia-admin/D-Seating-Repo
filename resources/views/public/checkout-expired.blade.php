<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Checkout expired</title>
    @include('partials.vite-assets-safe', ['entries' => ['resources/css/app.css', 'resources/js/app.js']])
</head>
<body class="public-flow-page flex min-h-screen items-center justify-center">
    <div class="w-full max-w-md px-4 py-12 text-center">
        <div class="mx-auto mb-6 flex h-14 w-14 items-center justify-center rounded-full bg-[var(--color-warning-bg)] ring-2 ring-[var(--color-warning-border)]">
            <svg class="h-7 w-7 text-[var(--color-warning-text)]" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/>
            </svg>
        </div>

        <h1 class="text-xl font-semibold text-app-ink">This checkout session has expired</h1>
        <p class="mt-3 text-sm leading-relaxed text-app-muted">
            The {{ (int) config('seating.online_hold_minutes', 10) }}-minute checkout window has passed. Any seats you selected have been released back to availability.
        </p>

        @if ($order->event)
            <a href="{{ route('public.event.seat-map', ['slug' => $order->event->slug]) }}"
               class="public-flow-btn-primary mt-8 inline-flex w-full max-w-xs justify-center">
                Go back and reselect seats
            </a>
        @else
            <a href="/"
               class="public-flow-btn-primary mt-8 inline-flex w-full max-w-xs justify-center">
                Back to home
            </a>
        @endif
    </div>
</body>
</html>
