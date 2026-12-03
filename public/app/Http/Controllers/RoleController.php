<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\Permission;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class RoleController extends Controller implements HasMiddleware
{

    public static function middleware(): array
    {
        return [
            // Replaces: $this->middleware('permission:role-list|...', ['only' => ['index','store']])
            new Middleware('permission:role-list|role-create|role-edit|role-delete', only: ['index', 'store']),

            // Replaces: $this->middleware('permission:role-create', ['only' => ['create','store']])
            new Middleware('permission:role-create', only: ['create', 'store']),

            // Replaces: $this->middleware('permission:role-edit', ['only' => ['edit','update']])
            new Middleware('permission:role-edit', only: ['edit', 'update']),

            // Replaces: $this->middleware('permission:role-delete', ['only' => ['destroy']])
            new Middleware('permission:role-delete', only: ['destroy']),
        ];
    }


    // Display the roles page (ONLY ONE PAGE)
    public function index(Request $request): View
    {
        $roles = Role::with('users', 'permissions')->get();
        $permissions = Permission::all();

        foreach($roles as $role) {
            $role->users_count = $role->users->count();
        }

        return view('content.apps.app-access-roles', compact('roles', 'permissions'));
    }

    // Get all roles for AJAX
    public function getRolesList()
    {
        $roles = Role::with('permissions', 'users')->get();

        $data = $roles->map(function($role, $index) {
            return [
                'no' => $index + 1,
                'uuid' => $role->uuid,
                'name' => $role->name,
                'permissions' => $role->permissions->pluck('name')->toArray(),
                'users_count' => $role->users->count()
            ];
        });

        return response()->json(['data' => $data]);
    }

    // Get all permissions for AJAX
    public function getAllPermissions()
    {
        $permissions = Permission::select('id', 'name')->get();
        return response()->json($permissions);
    }

    // Store role - Works for both AJAX and normal form submission
    public function store(Request $request)
    {
        if (!auth()->user()->hasPermissionTo('role-create')) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have permission to create roles'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|unique:roles,name',
            'permissions' => 'required|array'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $role = Role::create(['name' => $request->name]);

        if ($request->has('permissions')) {
            $role->syncPermissions($request->permissions);
        }

        return response()->json([
            'success' => true,
            'message' => 'Role created successfully'
        ]);

    }

    // Update role - Works for both AJAX and normal form submission
    public function update(Request $request, $uuid)
    {

         if (!auth()->user()->hasPermissionTo('role-edit')) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have permission to update roles'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|unique:roles,name,' . $uuid . ',uuid', 
            'permissions' => 'array'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $role = Role::where('uuid', $uuid)->firstOrFail();
        $role->name = $request->name;
        $role->save();

        $role->syncPermissions($request->permissions ?? []);

        return response()->json([
            'success' => true,
            'message' => 'Role updated successfully'
        ]);
    }

    // Delete role - Works for both AJAX and normal form submission
    public function destroy($uuid)
    {
        $role = Role::where('uuid', $uuid)->firstOrFail();

    if ($role->users->count() > 0) {
        return response()->json([
            'success' => false,
            'message' => 'Cannot delete role because it has assigned users'
        ], 422);
    }

    $role->delete();

    return response()->json([
        'success' => true,
        'message' => 'Role deleted successfully'
    ]);
  }
}
