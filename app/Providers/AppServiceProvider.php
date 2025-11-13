<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;
use App\Models\Permission;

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
        // Get all existing permissions and define gates for them
        $permissions = Permission::pluck('name')->toArray();
        
        foreach ($permissions as $permission) {
            Gate::define($permission, function ($user) use ($permission) {
                return $user->hasPermission($permission);
            });
        }
        
        // As fallback, define a generic gate for any permission that might be checked
        Gate::before(function ($user, $ability) {
            // Check if the user has the specific permission
            return $user->hasPermission($ability);
        });
    }
}
