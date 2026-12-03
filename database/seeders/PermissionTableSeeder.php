<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Permission;

class PermissionTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
         $permissions = [
            'role-list',
            'role-create',
            'role-edit',
            'role-delete',
            'user-list',
            'user-create',
            'user-edit',
            'user-delete',
            'setting-list',
            'setting-create',
            'setting-edit',
            'setting-delete',
            'village-list',
            'village-create',
            'village-edit',
            'village-delete',
            'pwr-list',
            'pwr-create',
            'pwr-edit',
            'pwr-delete',
            'lip-list',
            'lip-create',
            'lip-edit',
            'lip-delete',
            'lip-approve',
            'lip-reject',
            'lip-submit',
            'psc-list',
            'psc-create',
            'psc-edit',
            'psc-delete',
            'sme-list',
            'sme-create',
            'sme-edit',
            'sme-delete',
            'cpi-list',
            'cpi-create',
            'cpi-edit',
            'cpi-delete',
            'igg-list',
            'igg-create',
            'igg-edit',
            'igg-delete',
 	    'social-engagement-list',
            'social-engagement-create',
            'social-engagement-edit',
            'social-engagement-delete',
            'social-engagement-approve',
            'social-engagement-review',
            'social-engagement-submit',
            'tevet-list',
            'tevet-create',
            'tevet-edit',
            'tevet-delete',
            'tevet-approve',
            'tevet-reject',
            'tevet-submit',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(
                ['name' => $permission, 'guard_name' => 'web']
            );
        }
    }
}

