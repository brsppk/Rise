<?php

namespace App\Http\Controllers\apps;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Role;
use App\Models\Permission;

class AccessRoles extends Controller
{
  public function index()
  {
     // Get all roles with their users and permissions
        $roles = Role::with('users', 'permissions')->get();

        // Get all permissions
        $permissions = Permission::all();

        // Add users count to each role
        foreach($roles as $role) {
            $role->users_count = $role->users->count();
        }

        return view('content.apps.app-access-roles', compact('roles', 'permissions'));
  }
}
