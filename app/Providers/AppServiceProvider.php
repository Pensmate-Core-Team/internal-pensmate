<?php

namespace App\Providers;

use App\Models\User;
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
        //
        Gate::define('manage-members', fn (User $user) => $user->is_active && $user->isAdmin());
        Gate::define('manage-points', fn (User $user) => $user->is_active && $user->isAdmin());
        Gate::define('verify-points', fn (User $user) => $user->is_active
            && ($user->isAdmin() || ($user->role === 'coordinator' && User::divisionKey($user->division) !== '')));
    }
}
