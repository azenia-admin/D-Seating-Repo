<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Floor Plan Designer')</title>
    @include('partials.vite-assets-safe', ['entries' => [
        'resources/css/toast-stack.css',
        'resources/js/seat-planner-react/laravel-entry.tsx',
    ]])
</head>
    @php
        $toastSuccess = session('toast_success') ?? session('success');
        $toastError = session('toast_error');
        $toastWarning = session('toast_warning');
    @endphp
<body
    class="bg-gray-50 antialiased"
    {!! $toastSuccess ? 'data-admin-toast-success="'.e($toastSuccess).'"' : '' !!}
    {!! $toastError ? 'data-admin-toast-error="'.e($toastError).'"' : '' !!}
    {!! $toastWarning ? 'data-admin-toast-warning="'.e($toastWarning).'"' : '' !!}
>
    @yield('content')
</body>
</html>
