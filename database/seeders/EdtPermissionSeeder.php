<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;

class EdtPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissionIds = [];

        foreach (['edt-list', 'edt-edit'] as $name) {
            $existing = DB::table('permissions')
                ->where('name', $name)
                ->where('guard_name', 'web')
                ->first();

            if ($existing) {
                $permissionIds[] = $existing->uuid;
                continue;
            }

            $uuid = (string) Str::uuid7();
            DB::table('permissions')->insert([
                'uuid' => $uuid,
                'name' => $name,
                'guard_name' => 'web',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $permissionIds[] = $uuid;
        }

        $roles = DB::table('roles')
            ->where('guard_name', 'web')
            ->whereIn('name', ['district_staff', 'dpc', 'head_office', 'Head Office', 'admin', 'Admin'])
            ->get(['uuid', 'name']);

        foreach ($roles as $role) {
            foreach ($permissionIds as $permissionId) {
                $linked = DB::table('role_has_permissions')
                    ->where('role_id', $role->uuid)
                    ->where('permission_id', $permissionId)
                    ->exists();

                if (! $linked) {
                    DB::table('role_has_permissions')->insert([
                        'permission_id' => $permissionId,
                        'role_id' => $role->uuid,
                    ]);
                }
            }
            $this->command?->info("Permissions given to role: {$role->name}");
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}