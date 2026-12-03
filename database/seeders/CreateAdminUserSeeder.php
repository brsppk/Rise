<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Role;
use App\Models\Permission;

class CreateAdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user = User::updateOrCreate(
            ['email' => 'rise@brsp.org.pk'],
            [
                'name' => 'Rise Admin',
                'password' => bcrypt('Balochistan@2025'),
            ]
        );

        $role = Role::firstOrCreate(['name' => 'Admin']);

        $permissions = Permission::pluck('name')->all();
        $role->syncPermissions($permissions);

        $user->assignRole($role);
    }
}


