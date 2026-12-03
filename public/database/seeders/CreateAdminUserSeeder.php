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
        $user = User::create([
            'name' => 'Rise Admin',
            'email' => 'rise@brsp.org.pk',
            'password' => bcrypt('Balochistan@2025')
        ]);

        $role = Role::create(['name' => 'Admin']);

        $permissions = Permission::pluck('uuid','uuid')->all();

        $role->syncPermissions($permissions);

        $user->assignRole([$role->uuid]);
    }
}
