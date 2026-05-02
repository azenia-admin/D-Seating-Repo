<!DOCTYPE html>
<html class="h-full" lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $layoutTitle ?? 'Organizer' }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet" />

        @include('partials.vite-assets-safe', ['entries' => ['resources/css/app.css', 'resources/js/app.js']])

        <style>
            .guest-nav-link {
                font-size: 0.875rem;
                font-weight: 500;
                color: var(--color-muted);
                transition: color 0.15s;
                white-space: nowrap;
            }
            .guest-nav-link:hover { color: var(--color-text); }

            .guest-btn-outline {
                display: inline-flex;
                align-items: center;
                border: 1.5px solid var(--color-border);
                color: var(--color-text);
                padding: 0.45rem 1rem;
                border-radius: 8px;
                font-size: 0.875rem;
                font-weight: 500;
                transition: border-color 0.18s, background 0.18s, color 0.18s;
                white-space: nowrap;
                line-height: 1.4;
            }
            .guest-btn-outline:hover {
                border-color: var(--color-primary);
                background: var(--color-accent-soft);
                color: var(--color-primary);
            }

            .guest-btn-primary {
                display: inline-flex;
                align-items: center;
                background: var(--color-primary);
                color: #fff;
                padding: 0.45rem 1rem;
                border-radius: 8px;
                font-size: 0.875rem;
                font-weight: 600;
                transition: background 0.18s, box-shadow 0.18s;
                white-space: nowrap;
                line-height: 1.4;
            }
            .guest-btn-primary:hover {
                background: var(--color-primary-hover);
                box-shadow: 0 4px 14px rgba(13, 148, 136, 0.35);
            }
        </style>
    </head>
    @php
        $toastSuccess = session('toast_success') ?? session('success');
        $toastError = session('toast_error');
        $toastWarning = session('toast_warning');
    @endphp
    <body
        class="min-h-full bg-app-canvas font-sans text-app-ink antialiased"
        {!! $toastSuccess ? 'data-admin-toast-success="'.e($toastSuccess).'"' : '' !!}
        {!! $toastError ? 'data-admin-toast-error="'.e($toastError).'"' : '' !!}
        {!! $toastWarning ? 'data-admin-toast-warning="'.e($toastWarning).'"' : '' !!}
    >
        <div class="flex min-h-full flex-col">
            <header class="shrink-0 border-b border-app-border bg-app-surface shadow-[0_1px_0_0_rgb(15_23_42_/_0.04)]">
                <div class="mx-auto flex h-14 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
                    {{-- Logo / brand --}}
                    <a href="{{ url('/') }}" class="flex items-center gap-2 shrink-0">
                        <div style="width:28px;height:28px;background:var(--color-primary);border-radius:7px;display:flex;align-items:center;justify-content:center;">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <rect x="2" y="7" width="4" height="4" rx="1" fill="white"/>
                                <rect x="2" y="13" width="4" height="4" rx="1" fill="white" opacity="0.6"/>
                                <rect x="8" y="7" width="4" height="4" rx="1" fill="white"/>
                                <rect x="8" y="13" width="4" height="4" rx="1" fill="white" opacity="0.6"/>
                                <rect x="14" y="7" width="4" height="4" rx="1" fill="white"/>
                                <rect x="14" y="13" width="4" height="4" rx="1" fill="white" opacity="0.6"/>
                                <rect x="20" y="7" width="2" height="4" rx="1" fill="white" opacity="0.4"/>
                            </svg>
                        </div>
                        <span class="font-bold text-[0.95rem] tracking-tight text-app-ink leading-none">
                            {{ config('app.name', 'SeatSync') }}
                        </span>
                        <span class="hidden sm:inline-block rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-app-muted leading-none">
                            {{ __('Organizer') }}
                        </span>
                    </a>

                    {{-- Nav actions --}}
                    <nav class="flex flex-wrap items-center justify-end gap-2 sm:gap-3">
                        <a href="{{ url('/') }}" class="guest-nav-link">
                            {{ __('Home') }}
                        </a>

                        @if (Route::has('login') && ! request()->routeIs('login'))
                            <a href="{{ route('login') }}" class="guest-btn-outline">
                                {{ __('Sign in') }}
                            </a>
                        @endif

                        @if (Route::has('register') && ! request()->routeIs('register'))
                            <a href="{{ route('register') }}" class="guest-btn-primary">
                                {{ __('Get started') }}
                            </a>
                        @endif
                    </nav>
                </div>
            </header>

            <main class="flex flex-1 flex-col justify-center px-4 py-12 sm:px-6 lg:px-8">
                {{ $slot }}
            </main>
        </div>

        <x-admin.toast-stack />
    </body>
</html>
