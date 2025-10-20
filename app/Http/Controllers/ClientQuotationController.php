<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\ClientProject;
use App\Models\ClientQuotation;
use App\Models\ClientQuotationApprover;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ClientQuotationController extends Controller
{
    // ✅ Upload and attach files to a project
    public function store(Request $request)
    {
        $request->validate([
            'client_name' => 'required|string|max:255',
            'billing_address' => 'nullable|string',
            'product_name' => 'required|string|max:255',
            'files.*' => 'nullable|file|max:10240' // 10MB per file
        ]);

        // Create or get client
        $client = Client::firstOrCreate(
            ['client_name' => $request->client_name],
            [
                'billing_address' => $request->billing_address,
                'created_by' => Auth::id()
            ]
        );

        // Create new project
        $project = ClientProject::create([
            'client_id' => $client->id,
            'product_name' => $request->product_name,
            'status' => 'pending',
            'created_by' => Auth::id()
        ]);

        // ✅ Ensure files is always treated as an array
        $files = $request->file('files');

        $quotation = null;

        if (!empty($files)) {
            foreach ((array) $files as $file) {
                if ($file && $file->isValid()) {
                    try {
                        $path = $file->store('quotations', 'public');

                        \Log::info('Saving quotation', [
                            'client_id' => $client->id,
                            'project_id' => $project->id,
                            'file_name' => $file->getClientOriginalName(),
                            'file_path' => $path,
                        ]);

                        $quotation = ClientQuotation::create([
                            'client_id'   => $client->id,  // ✅ THIS LINE IS REQUIRED
                            'project_id'  => $project->id,
                            'file_name'   => $file->getClientOriginalName(),
                            'file_path'   => $path,
                            'uploaded_by' => Auth::id(),
                            'status'      => 'pending'
                        ]);
                    } catch (\Exception $e) {
                        \Log::error('Failed to save file or record', [
                            'error' => $e->getMessage(),
                            'file_name' => $file->getClientOriginalName(),
                        ]);
                    }
                }
            }
        }

        // ✅ Save approvers and notifiers (if sent)
        // ✅ Normalize approvers input
        $approvers = $request->approvers;
        if (is_string($approvers)) {
            $approvers = json_decode($approvers, true) ?? [];
        }

        if ($quotation && !empty($approvers)) {
            \Log::info('📥 Normalized Approvers', ['data' => $approvers]);

            foreach ($approvers as $approverId) {
                ClientQuotationApprover::create([
                    'quotation_id' => $quotation->id,
                    'user_id' => $approverId,
                    'type' => 'approver',
                ]);

                \Log::info('✅ Approver saved', [
                    'quotation_id' => $quotation->id,
                    'user_id' => $approverId,
                ]);
            }
        }


        $notifiers = $request->notifiers;
        if (is_string($notifiers)) {
            $notifiers = json_decode($notifiers, true) ?? [];
        }

        if ($quotation && !empty($notifiers)) {
            \Log::info('📥 Normalized Notifiers', ['data' => $notifiers]);

            foreach ($notifiers as $notifierId) {
                ClientQuotationApprover::create([
                    'quotation_id' => $quotation->id,
                    'user_id' => $notifierId,
                    'type' => 'notifier',
                ]);
            }
        }

        return response()->json([
            'message' => 'Quotation created successfully',
            'client' => $client,
            'project' => $project
        ]);
    }

    // ✅ Fetch all files for a project
    public function showByProject($projectId)
    {
        $files = ClientQuotation::where('project_id', $projectId)->get();
        return response()->json($files);
    }

    // ✅ Delete a file
    public function destroy($id)
    {
        $file = ClientQuotation::findOrFail($id);

        if (Storage::disk('public')->exists($file->file_path)) {
            Storage::disk('public')->delete($file->file_path);
        }

        $file->delete();

        return response()->json(['message' => 'File deleted successfully']);
    }

    public function getQuotationUsers()
    {
        $approvers = User::whereHas('roles', function ($q) {
            $q->where('name', 'quotation_approver');
        })->get(['id', 'username', 'email']);

        $notifiers = User::whereHas('roles', function ($q) {
            $q->where('name', 'quotation_notifier');
        })->get(['id', 'username', 'email']);

        return response()->json([
            'approvers' => $approvers,
            'notifiers' => $notifiers,
        ]);
    }

    public function pending()
    {
        $userId = Auth::id();

        // ✅ Fetch all pending quotations (not just approver-specific)
        $quotations = ClientQuotation::with([
            'project.client',
            'uploadedBy',
            'approvers.user',
            'notifiers.user'
        ])
        ->where('status', 'pending')
        ->orderByDesc('created_at')
        ->get();

        // ✅ Add a flag to indicate if current user can act (approve/reject)
        $quotations->transform(function ($q) use ($userId) {
            $isApprover = $q->approvers->contains(fn($a) => $a->user_id == $userId && $a->type == 'approver');
            $q->can_act = $isApprover;
            return $q;
        });

        return response()->json($quotations);
    }

    // ✅ Get all approved quotations
    public function approved()
    {
        $quotations = ClientQuotation::with(['project.client', 'approvers.user', 'notifiers.user', 'uploadedBy'])
            ->where('status', 'approved')
            ->orderBy('updated_at', 'desc')
            ->get();

        return response()->json($quotations);
    }

    // ✅ Get all declined quotations
    public function declined()
    {
        $quotations = ClientQuotation::with(['project.client', 'approvers.user', 'notifiers.user', 'uploadedBy'])
            ->where('status', 'rejected')
            ->orderBy('updated_at', 'desc')
            ->get();

        return response()->json($quotations);
    }



    public function approveOrReject($id, Request $request)
    {
        $request->validate([
            'action'  => 'required|in:approve,reject',
            'remarks' => 'nullable|string|max:1000',
        ]);

        \Log::info('Quotation approval request', [
            'quotation_id' => $id,
            'user_id' => Auth::id(),
            'action' => $request->action,
            'remarks' => $request->remarks
        ]);

        $userId = Auth::id();

        try {
            // ✅ Find the approver record for this quotation + user
            $approver = ClientQuotationApprover::where('quotation_id', $id)
                ->where('user_id', $userId)
                ->first();

            if (!$approver) {
                return response()->json([
                    'message' => 'You are not authorized to act on this quotation.',
                ], 403);
            }

            // ✅ Update approver action
            $approver->status      = $request->action === 'approve' ? 'approved' : 'rejected';
            $approver->remarks     = $request->remarks ?? null;
            $approver->actioned_at = now();
            $approver->save();

            // ✅ Check if all approvers have approved / any rejected
            $quotation = ClientQuotation::with('approvers')->findOrFail($id);
            $allApproved = $quotation->approvers->every(fn($a) => $a->status === 'approved');
            $anyRejected = $quotation->approvers->contains(fn($a) => $a->status === 'rejected');

            if ($anyRejected) {
                $quotation->status = 'rejected';
                $quotation->declined_at = now();
            } elseif ($allApproved) {
                $quotation->status = 'approved';
                $quotation->approved_at = now();
            } else {
                $quotation->status = 'pending'; // keep pending until all act
            }

            $quotation->save();

            \Log::info('Quotation approval updated', [
                'quotation_id' => $id,
                'user_id' => $userId,
                'action' => $request->action,
                'remarks' => $request->remarks
            ]);

            return response()->json([
                'message' => 'Quotation ' . ucfirst($request->action) . 'd successfully.',
                'quotation_status' => $quotation->status,
            ], 200);

        } catch (\Exception $e) {
            \Log::error('Approval error', ['error' => $e->getMessage()]);
            return response()->json([
                'message' => 'An error occurred while updating the quotation.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function show($id)
    {
        $quotation = ClientQuotation::with(['project.client', 'approvers.user', 'notifiers.user', 'uploadedBy'])
            ->find($id);

        if (!$quotation) {
            return response()->json(['error' => 'Quotation not found or inaccessible.'], 404);
        }

        return response()->json($quotation);
    }


}
