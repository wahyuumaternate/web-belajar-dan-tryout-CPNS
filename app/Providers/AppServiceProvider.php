<?php

namespace App\Providers;

use App\Support\AppPermissions;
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
        // Hanya dua peran (PRD Pengguna & peran): super admin memegang semua fitur pengelolaan.
        Gate::before(function ($user, string $ability) {
            return $user->hasRole(AppPermissions::ROLE_SUPER_ADMIN) ? true : null;
        });
    }
}
