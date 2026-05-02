<!DOCTYPE html>
<html class="h-full" lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>@yield('title', 'Admin') — {{ config('app.name', 'Laravel') }}</title>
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
        <div class="admin-shell flex min-h-screen">
            <div
                data-admin-sidebar-overlay
                class="fixed inset-0 z-30 bg-slate-900/50 opacity-0 pointer-events-none transition-opacity duration-200 lg:hidden"
                aria-hidden="true"
            ></div>

            @include('admin.partials.sidebar')

            <div class="flex min-w-0 flex-1 flex-col lg:pl-64">
                @include('admin.partials.header')

                <main class="flex-1 px-4 py-8 sm:px-6 lg:px-8">
                    @yield('content')
                </main>

                @include('admin.partials.footer')
            </div>
        </div>

        <x-admin.toast-stack />

        @stack('scripts')
    </body>
</html>
