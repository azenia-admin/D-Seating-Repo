<?php

use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin.guest' => \App\Http\Middleware\AdminGuest::class,
            'admin.auth' => \App\Http\Middleware\AdminAuth::class,
            'auth.admin' => \App\Http\Middleware\AdminAuth::class,
            'role' => \App\Http\Middleware\RoleMiddleware::class,
            'event.module' => \App\Http\Middleware\EnsureEventModuleEnabled::class,
        ]);

        Authenticate::redirectUsing(function (Request $request): string {
            return $request->routeIs('admin.*')
                ? route('admin.login')
                : url('/');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
