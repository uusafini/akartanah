<?php

namespace App\Providers;

use Illuminate\Support\Facades\Gate;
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
        //
    }
}
