<?php

namespace App\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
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
        // Superadmin boleh semua; peran lain mengikuti izin di database.
        Gate::before(fn ($user) => $user->hasRole('Superadmin') ? true : null);

        // Di hosting: semua tautan memakai https bila APP_URL https (hindari konten campuran di belakang proxy).
        if ($this->app->isProduction() && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }
    }
}
