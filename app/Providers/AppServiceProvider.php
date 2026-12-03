<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Vite;
use App\Models\Permission;
use App\Models\Role;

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
        // Ensure essential TVET permissions exist to avoid PermissionDoesNotExist exceptions
        try {
            $tvetPermissions = [
                'tevet-list',
                'tevet-create',
                'tevet-edit',
                'tevet-delete',
                'tevet-approve',
                'tevet-reject',
                'tevet-submit',
            ];

            foreach ($tvetPermissions as $perm) {
                Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
            }

            $adminRole = Role::where('name', 'Admin')->orWhere('name', 'admin')->first();
            if ($adminRole) {
                $allPermissions = Permission::pluck('name')->all();
                $adminRole->syncPermissions($allPermissions);
            }
        } catch (\Exception $e) {
            // Ignore if permissions table doesn't exist yet (migrations not run)
        }

        Vite::useStyleTagAttributes(function (?string $src, string $url, ?array $chunk, ?array $manifest) {
            if ($src !== null) {
                return [
                    'class' => preg_match("/(resources\/assets\/vendor\/scss\/(rtl\/)?core)-?.*/i", $src) ? 'template-customizer-core-css' : (preg_match("/(resources\/assets\/vendor\/scss\/(rtl\/)?theme)-?.*/i", $src) ? 'template-customizer-theme-css' : '')
                ];
            }
            return [];
        });
    }
}
