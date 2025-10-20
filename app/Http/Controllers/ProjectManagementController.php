<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\ClientProject;
use Illuminate\Http\Request;

class ProjectManagementController extends Controller
{
    // public function overview()
    // {
    //     // ✅ Fetch all clients with their projects and only approved/pending quotations
    //     $clients = Client::with(['projects.quotations' => function ($query) {
    //             $query->whereIn('status', ['approved', 'pending'])
    //                 ->latest('created_at'); // 🆕 Show latest quotations first
    //         }])
    //         ->with([
    //             'projects.quotations.uploadedBy',
    //             'projects.quotations.approvers.user' // ✅ add approvers + their users
    //         ])

    //         ->latest('created_at') // 🆕 Show latest clients first
    //         ->get();


    //     // ✅ Transform data for frontend
    //     $data = $clients->map(function ($client) {
    //         return [
    //             'id' => $client->id,
    //             'client_name' => $client->client_name,
    //             'projects' => $client->projects->map(function ($project) {
    //                 return [
    //                     'id' => $project->id,
    //                     'product_name' => $project->product_name,
    //                     'status' => $project->status,
    //                     'quotations' => $project->quotations->map(function ($quotation) {
    //                         return [
    //                             'id' => $quotation->id,
    //                             'file_name' => $quotation->file_name,
    //                             'file_path' => $quotation->file_path,
    //                             'status' => $quotation->status,
    //                             'uploaded_by' => $quotation->uploadedBy?->username,
    //                             'created_at' => $quotation->created_at->toDateTimeString(),
    //                             'approvers' => $quotation->approvers->map(function ($a) {
    //                             return [
    //                                 'id' => $a->id,
    //                                 'status' => $a->status,
    //                                 'user' => [
    //                                     'id' => $a->user?->id,
    //                                     'username' => $a->user?->username,
    //                                     'email' => $a->user?->email,
    //                                 ],
    //                             ];
    //                         }),
    //                         ];
    //                     }) ?? [],
    //                 ];
    //             }) ?? [],
    //         ];
    //     });

    //     return response()->json($data);
    // }
    public function overview(Request $request)
    {
        // 🧮 Get pagination params (defaults: page 1, 10 per page)
        $perPage = $request->get('per_page', 10);
        $page = $request->get('page', 1);

        // ✅ Fetch clients with their projects and only approved/pending quotations
        $clients = Client::with(['projects.quotations' => function ($query) {
                $query->whereIn('status', ['approved', 'pending'])
                    ->latest('created_at');
            }])
            ->with([
                'projects.quotations.uploadedBy',
                'projects.quotations.approvers.user'
            ])
            ->latest('created_at')
            ->paginate($perPage, ['*'], 'page', $page); // ✅ pagination here

        // ✅ Transform data
        $data = $clients->getCollection()->map(function ($client) {
            return [
                'id' => $client->id,
                'client_name' => $client->client_name,
                'projects' => $client->projects->map(function ($project) {
                    return [
                        'id' => $project->id,
                        'product_name' => $project->product_name,
                        'status' => $project->status,
                        'quotations' => $project->quotations->map(function ($quotation) {
                            return [
                                'id' => $quotation->id,
                                'file_name' => $quotation->file_name,
                                'file_path' => $quotation->file_path,
                                'status' => $quotation->status,
                                'uploaded_by' => $quotation->uploadedBy?->username,
                                'created_at' => $quotation->created_at->toDateTimeString(),
                                'approvers' => $quotation->approvers->map(function ($a) {
                                    return [
                                        'id' => $a->id,
                                        'status' => $a->status,
                                        'user' => [
                                            'id' => $a->user?->id,
                                            'username' => $a->user?->username,
                                            'email' => $a->user?->email,
                                        ],
                                    ];
                                }),
                            ];
                        }) ?? [],
                    ];
                }) ?? [],
            ];
        });

        // ✅ Replace the paginator’s collection with our transformed data
        $clients->setCollection($data);

        return response()->json($clients);
    }


    public function show($id)
    {
        // ✅ Fetch project by ID
        $project = ClientProject::with(['client', 'quotations.uploadedBy'])
            ->find($id);

        if (!$project) {
            return response()->json(['error' => 'Project not found'], 404);
        }

        return response()->json($project);
    }
}
