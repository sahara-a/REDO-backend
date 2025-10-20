<?php

namespace App\Http\Controllers;

use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ClientController extends Controller
{
    // ✅ Get all clients (with their projects)
    public function index()
    {
        return Client::with('projects')->get();
    }

    // ✅ Add a new client
    public function store(Request $request)
    {
        $data = $request->validate([
            'client_name' => 'required|string|max:255',
            'billing_address' => 'nullable|string'
        ]);

        $data['created_by'] = Auth::id();

        $client = Client::create($data);

        return response()->json([
            'message' => 'Client created successfully',
            'client' => $client
        ], 201);
    }

    // ✅ View single client (with projects)
    public function show($id)
    {
        $client = Client::with('projects')->findOrFail($id);
        return response()->json($client);
    }

    // ✅ Update client info
    public function update(Request $request, $id)
    {
        $client = Client::findOrFail($id);

        $data = $request->validate([
            'client_name' => 'string|max:255',
            'billing_address' => 'nullable|string'
        ]);

        $client->update($data);

        return response()->json(['message' => 'Client updated', 'client' => $client]);
    }

    // ✅ Delete client
    public function destroy($id)
    {
        $client = Client::findOrFail($id);
        $client->delete();

        return response()->json(['message' => 'Client deleted']);
    }
}
