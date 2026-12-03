<?php

namespace App\Http\Controllers;
use App\Models\User;
use App\Models\Location;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class UserController extends Controller
{
     // Function to get all roles
    public function getRoles()
    {
        $roles = Role::pluck('name', 'name')->all();

        return response()->json($roles);
    }

    // Function to get all districts (type = 1)
    public function getDistricts()
    {
        $districts = location::where('type', 1)->select('id', 'name')->orderBy('name')->get();

        return response()->json($districts);
    }


   // Method to return users data for DataTable
    public function getUsers(Request $request)
    {
       $users = User::latest()->get();

      $data = $users->map(function($user, $index) {
          // Convert status from 1/0 to active/inactive
          $status = $user->status == 1 ? 'active' : 'inactive';

          return [
              'no' => $index + 1,
              'id' => $user->id,
              'name' => $user->name,
              'email' => $user->email,
              'role' => $user->getRoleNames()->first() ?? 'Subscriber',
              'status' => $status,
              'district_id' => $user->district_id,  // This must exist
              'district_name' => $user->location ? $user->location->name : 'N/A',
              'show_url' => route('users.show', $user->id),
              'edit_url' => route('users.edit', $user->id),
              'delete_url' => route('users.destroy', $user->id),
              'csrf_token' => csrf_token()
          ];
      });

      return response()->json([
          'data' => $data
      ]);

    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $data = User::latest()->paginate(5);
        $districts = location::where('type', 1)->get();
        $roles = Role::pluck('name', 'name')->all();

        return view('content.apps.app-user-list',compact('data', 'districts', 'roles'))
            ->with('i', ($request->input('page', 1) - 1) * 5);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
         // Validate the request
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:6|same:password_confirmation',
            'district_id' => 'required|exists:locations,id',
            'roles' => 'required'
        ]);

        // Check if validation fails
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        // Create user
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'district_id' => $request->district_id,
            'status' => 1  // Default active status
        ]);

        // Assign role to user
        $user->assignRole($request->roles);

        // Return success response
        return response()->json([
            'success' => true,
            'message' => 'User created successfully',
            'user' => $user
        ]);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
                $validator = Validator::make($request->all(), [
              'name' => 'required|string|max:255',
              'email' => 'required|email|unique:users,email,' . $id,
              'district_id' => 'nullable|exists:locations,id',
              'role' => 'required',
              'status' => 'nullable|in:0,1'
          ]);

          if ($validator->fails()) {
              return response()->json([
                  'success' => false,
                  'errors' => $validator->errors()
              ], 422);
          }

          $user = User::findOrFail($id);
          $user->name = $request->name;
          $user->email = $request->email;
          $user->district_id = $request->district_id;
          $user->status = $request->status ?? 1;

          // Update password only if provided
          if ($request->filled('password')) {
              $user->password = Hash::make($request->password);
          }

          $user->save();

          // Sync role (remove old roles and assign new one)
          $user->syncRoles([$request->role]);

          return response()->json([
              'success' => true,
              'message' => 'User updated successfully',
              'user' => $user
          ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
         $user = User::findOrFail($id);
          $user->delete();

          return response()->json([
              'success' => true,
              'message' => 'User deleted successfully'
          ]);
    }
}
