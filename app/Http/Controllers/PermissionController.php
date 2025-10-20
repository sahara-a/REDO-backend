<?php

namespace App\Http\Controllers;

use App\Models\Permission;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PermissionController extends Controller
{
    public function index()
    {
        return Permission::paginate(20);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'   => 'required|string|max:100|unique:permissions,name',
            'module' => 'required|string|max:50',
            'section'=> 'nullable|string|max:50',
            'action' => 'required|string|max:20'
        ]);

        $perm = Permission::create($data);

        return response()->json($perm, 201);
    }

    public function show($id)
    {
        return Permission::findOrFail($id);
    }

    public function update(Request $request, $id)
    {
        $perm = Permission::findOrFail($id);

        $data = $request->validate([
            'name'   => ['string','max:100', Rule::unique('permissions')->ignore($perm->id)],
            'module' => 'string|max:50',
            'section'=> 'nullable|string|max:50',
            'action' => 'string|max:20'
        ]);

        $perm->update($data);

        return response()->json($perm);
    }

    public function destroy($id)
    {
        $perm = Permission::findOrFail($id);
        $perm->delete(); // soft delete
        return response()->json(['message' => 'Permission deleted']);
    }
}
