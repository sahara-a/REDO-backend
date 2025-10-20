<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index()
    {
        return User::with('roles')->paginate(10);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'username' => 'required|string|max:50|unique:users,username',
            'email'    => 'required|email|max:100|unique:users,email',
            'password' => 'required|string|min:8',
            'is_active'=> 'boolean'
        ]);

        $data['password'] = Hash::make($data['password']);
        $user = User::create($data);

        return response()->json($user, 201);
    }

    public function show($id)
    {
        return User::with('roles.permissions')->findOrFail($id);
    }


    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $data = $request->validate([
            'username' => ['string','max:50', Rule::unique('users')->ignore($user->id)],
            'email'    => ['email','max:100', Rule::unique('users')->ignore($user->id)],
            'password' => 'nullable|string|min:8',
            'is_active'=> 'boolean'
        ]);

        if (!empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $user->update($data);

        return response()->json($user);
    }

    public function destroy($id)
    {
        $user = User::findOrFail($id);
        $user->delete(); // soft delete
        return response()->json(['message' => 'User deleted']);
    }

    public function assignRoles(Request $request, $id)
    {
        $user = User::findOrFail($id);
        $roleIds = $request->validate([
            'roles' => 'required|array',
            'roles.*' => 'exists:roles,id'
        ])['roles'];

        $user->roles()->sync($roleIds);
        return response()->json($user->load('roles'));
    }

    public function me(Request $request)
    {
        $user = $request->user()->load('roles.permissions');
        return response()->json($user);
    }

    
}
