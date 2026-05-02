<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Floor Plan Designer')</title>

    @include('partials.vite-assets-safe', ['entries' => ['resources/css/seat-planner.css', 'resources/css/toast-stack.css', 'resources/js/seat-planner/app.js']])
</head>
<body class="seat-planner-body">
    @yield('content')
</body>
</html>

