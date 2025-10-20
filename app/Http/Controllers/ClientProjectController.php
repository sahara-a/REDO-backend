<?php

namespace App\Http\Controllers;

use App\Models\ClientProject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ClientProjectController extends Controller
{
    // ✅ Get all projects (with client + quotations)
    public function index()
    {
        return ClientProject::with(['client', 'quotations'])->get();
    }

    // ✅ Add new project
    public function store(Request $request)
    {
        $data = $request->validate([
            'client_id' => 'required|exists:clients,id',
            'product_name' => 'required|string|max:255',
            'status' => 'nullable|string|max:50'
        ]);

        $data['created_by'] = Auth::id();

        $project = ClientProject::create($data);

        return response()->json([
            'message' => 'Project created successfully',
            'project' => $project
        ], 201);
    }

    // ✅ Show project
    public function show($id)
    {
        $project = ClientProject::with(['client', 'quotations'])->findOrFail($id);
        return response()->json($project);
    }

    // ✅ Update status (approve, reject, sign, etc.)
    public function updateStatus(Request $request, $id)
    {
        $project = ClientProject::findOrFail($id);

        $data = $request->validate([
            'status' => 'required|string|in:pending,approved,rejected,signed'
        ]);

        $project->status = $data['status'];

        if ($data['status'] === 'approved') {
            $project->approved_at = now();
        } elseif ($data['status'] === 'rejected') {
            $project->rejected_at = now();
        } elseif ($data['status'] === 'signed') {
            $project->signed_at = now();
        }

        $project->save();

        return response()->json([
            'message' => "Project marked as {$project->status}",
            'project' => $project
        ]);
    }
}
