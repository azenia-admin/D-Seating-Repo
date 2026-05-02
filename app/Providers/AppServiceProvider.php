<?php

namespace App\Providers;

use App\Models\EventDisplayLink;
use App\View\Composers\OrganizerEventPermissionComposer;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Schema::defaultStringLength(191);

        $caBundle = config('services.http_client.ssl_ca_bundle');
        if (is_string($caBundle) && $caBundle !== '' && is_readable($caBundle)) {
            Http::globalOptions(['verify' => $caBundle]);
        }

        View::composer(
            [
                'layouts.organizer',
                'dashboard',
                'events.*',
                'organizer.*',
                'event-team-invitation.*',
            ],
            OrganizerEventPermissionComposer::class,
        );

        Route::bind('display_link', function (string $value): EventDisplayLink {
            return EventDisplayLink::query()->whereKey($value)->firstOrFail();
        });
    }
}
