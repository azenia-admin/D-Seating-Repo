<!DOCTYPE html>
<html class="h-full" lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>@yield('title', 'Sign in')</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet" />
        @include('partials.vite-assets-safe', ['entries' => ['resources/css/app.css', 'resources/js/app.js']])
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
                <div class="mx-auto flex h-14 max-w-7xl items-center px-4 sm:px-6 lg:px-8">
                    <div class="flex items-center gap-3">
                        <span class="rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-semibold uppercase tracking-wide text-app-muted">
                            {{ __('Admin') }}
                        </span>
                    </div>
                </div>
            </header>

            <main class="flex flex-1 flex-col justify-center px-4 py-12 sm:px-6 lg:px-8">
                @yield('content')
            </main>
        </div>

        <x-admin.toast-stack />

        @stack('scripts')
    </body>
</html>
