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
        // Only load permissions if the table exists
        if (class_exists('\App\Models\Permission') && $this->tableExists('permissions')) {
            $permissions = \App\Models\Permission::pluck('name')->toArray();

            foreach ($permissions as $permission) {
                Gate::define($permission, function ($user) use ($permission) {
                    return $user->hasPermission($permission);
                });
            }
        }

        // As fallback, define a generic gate for any permission that might be checked
        Gate::before(function ($user, $ability) {
            // Check if the user has the specific permission
            return $user->hasPermission($ability);
        });
    }

    /**
     * Check if a table exists in the database
     */
    private function tableExists($table): bool
    {
        try {
            return \Illuminate\Support\Facades\Schema::hasTable($table);
        } catch (\Exception $e) {
            return false;
        }
    }
}
