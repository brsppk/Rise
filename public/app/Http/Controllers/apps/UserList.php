<?php

namespace App\Http\Controllers\apps;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\location;
use App\Models\Role;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class UserList extends Controller
{
   public function index(Request $request)
    {
        $data = User::latest()->paginate(5);
        $districts = location::where('type', 1)->get();
        $roles = Role::pluck('name', 'name')->all();

        return view('content.apps.app-user-list',compact('data', 'districts', 'roles'))
            ->with('i', ($request->input('page', 1) - 1) * 5);
    }

}
