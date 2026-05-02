<?php

use App\Http\Controllers\Admin\Auth\LoginController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EventController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\OrganizerController;
use App\Http\Controllers\Admin\SiteSettingController;
use App\Http\Controllers\Admin\TicketTypeController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/', function () {
        return auth('admin')->check()
            ? redirect()->route('admin.dashboard')
            : redirect()->route('admin.login');
    })->name('index');

    Route::middleware('admin.guest')->group(function (): void {
        Route::get('login', [LoginController::class, 'create'])->name('login');
        Route::post('login', [LoginController::class, 'store'])
            ->name('login.attempt')
            ->middleware('throttle:10,1');
    });

    Route::middleware('admin.auth')->group(function (): void {
        Route::post('logout', [LoginController::class, 'destroy'])->name('logout');
        Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::get('users/{user}', [UserController::class, 'show'])->name('users.show');
        Route::post('users/{user}/impersonate', [UserController::class, 'impersonate'])
            ->middleware('throttle:30,1')
            ->name('users.impersonate');

        Route::resource('organizers', OrganizerController::class)->except(['show', 'destroy']);
        Route::get('organizers/{organizer}/dashboard', [OrganizerController::class, 'dashboard'])->name('organizers.dashboard');
        Route::post('organizers/{organizer}/toggle-status', [OrganizerController::class, 'toggleStatus'])
            ->middleware('throttle:30,1')
            ->name('organizers.toggle-status');

        Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');

        Route::get('events', [EventController::class, 'index'])->name('events.index');
        Route::get('events/{event}', [EventController::class, 'show'])->name('events.show');
        Route::post('events/{event}/publish', [EventController::class, 'publish'])
            ->middleware('throttle:30,1')
            ->name('events.publish');
        Route::post('events/{event}/unpublish', [EventController::class, 'unpublish'])
            ->middleware('throttle:30,1')
            ->name('events.unpublish');

        Route::resource('ticket-types', TicketTypeController::class)->except(['show']);

        Route::get('settings/footer', [SiteSettingController::class, 'editFooter'])->name('settings.footer.edit');
        Route::post('settings/footer', [SiteSettingController::class, 'updateFooter'])
            ->middleware('throttle:30,1')
            ->name('settings.footer.update');
    });
});
