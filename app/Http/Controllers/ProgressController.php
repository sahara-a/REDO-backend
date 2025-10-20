<?php

namespace App\Http\Controllers;

use App\Models\ClientQuotation;
use App\Models\ProgressScope;
use App\Models\ProgressTask;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProgressController extends Controller
{
    /**
     * List scopes (with tasks eager loaded) for a quotation.
     * GET /api/quotations/{quotationId}/progress
     * Optional query:
     *  - status=pending|in_progress|completed|delayed   (filters tasks)
     *  - paginate=1&per_page=50                         (paginate scopes)
     *  - stats=true                                     (include simple stats)
     */
    public function indexScopes(Request $request, int $quotationId)
    {
        $quotation = ClientQuotation::find($quotationId);
        if (!$quotation) {
            return response()->json(['message' => 'Quotation not found'], 404);
        }

        $status    = $request->query('status');
        $withStats = $request->boolean('stats', true);
        $perPage   = (int) $request->query('per_page', 10);
        $paginate  = $request->boolean('paginate', false);

        $scopesQuery = ProgressScope::with([
            'tasks' => function ($q) use ($status) {
                if ($status) {
                    $q->where('status', $status);
                }
                $q->orderBy('expected_completion_date')->orderBy('id');
            }
        ])
        ->where('id_client_quotation', $quotationId)
        ->orderByDesc('id');

        $scopes = $paginate
            ? $scopesQuery->paginate($perPage)
            : $scopesQuery->get();

        // Compute per-scope progress (completed/total)
        if ($withStats) {
            $scopes->each(function ($scope) {
                $total = $scope->tasks->count();
                $done  = $scope->tasks->where('status', 'completed')->count();
                $scope->progress_percent = $total > 0 ? (int) round(($done / $total) * 100) : 0;
            });
        }

        // Map DB field names -> UI field names for the response
        $mapScope = function ($s) {
            $s->title       = $s->scope_name;
            $s->description = $s->scope_description;
            return $s;
        };

        if ($paginate) {
            $scopes->getCollection()->transform($mapScope);
        } else {
            $scopes->transform($mapScope);
        }

        $overall = null;
        if ($withStats) {
            $scopeIds = ProgressScope::where('id_client_quotation', $quotationId)->pluck('id');
            $overall = [
                'total_scopes' => $scopeIds->count(),
                'total_tasks'  => ProgressTask::whereIn('id_scope', $scopeIds)->count(),
                'by_status'    => ProgressTask::select('status', DB::raw('COUNT(*) as cnt'))
                                    ->whereIn('id_scope', $scopeIds)
                                    ->groupBy('status')
                                    ->pluck('cnt', 'status'),
            ];
        }

        return response()->json([
            'quotation' => [
                'id'   => $quotation->id,
                'name' => $quotation->file_name,
            ],
            'stats' => $overall,
            'data'  => $scopes,
        ]);
    }

    /**
     * Create a new scope under a quotation.
     * POST /api/quotations/{quotationId}/progress/scope
     *
     * Accepts both UI names (title/description) and DB names, with DB prioritized.
     */
    public function storeScope(Request $request, int $quotationId)
    {
        $quotation = ClientQuotation::find($quotationId);
        if (!$quotation) {
            return response()->json(['message' => 'Quotation not found'], 404);
        }

        $v = $request->validate([
            // DB names (preferred)
            'scope_name'        => ['nullable', 'string', 'max:255'],
            'scope_description' => ['nullable', 'string'],
            // UI names (fallbacks)
            'title'             => ['nullable', 'string', 'max:255'],
            'description'       => ['nullable', 'string'],
            // extra meta (optional columns; add via migration)
            'start_date'        => ['nullable', 'date'],
            'end_date'          => ['nullable', 'date', 'after_or_equal:start_date'],
            'priority'          => ['nullable', Rule::in(['low','medium','high'])],
            'owner_id'          => ['nullable', 'integer'],
        ]);

        $row = [
            'id_client_quotation' => $quotationId,
            'scope_name'          => $v['scope_name']        ?? $v['title'] ?? null,
            'scope_description'   => $v['scope_description'] ?? $v['description'] ?? null,
            'start_date'          => $v['start_date'] ?? null,
            'end_date'            => $v['end_date'] ?? null,
            'priority'            => $v['priority'] ?? 'medium',
            'owner_id'            => $v['owner_id'] ?? null,
            'created_by'          => optional(Auth::user())->username ?? 'system',
        ];

        // Minimal required field
        if (empty($row['scope_name'])) {
            return response()->json(['errors' => ['scope_name' => ['The scope name field is required.']]], 422);
        }

        $scope = ProgressScope::create($row)->fresh('tasks');

        // add UI aliases on the way out
        $scope->title       = $scope->scope_name;
        $scope->description = $scope->scope_description;

        return response()->json($scope, 201);
    }

    /**
     * Update a scope.
     * PUT /api/progress/scope/{scopeId}
     *
     * Accepts DB names or UI names; DB names take precedence.
     */
    public function updateScope(Request $request, int $scopeId)
    {
        $scope = ProgressScope::find($scopeId);
        if (!$scope) {
            return response()->json(['message' => 'Scope not found'], 404);
        }

        $v = $request->validate([
            'scope_name'        => ['sometimes', 'string', 'max:255'],
            'scope_description' => ['nullable', 'string'],
            'title'             => ['sometimes', 'string', 'max:255'],
            'description'       => ['nullable', 'string'],
            'start_date'        => ['nullable', 'date'],
            'end_date'          => ['nullable', 'date', 'after_or_equal:start_date'],
            'priority'          => ['nullable', Rule::in(['low','medium','high'])],
            'owner_id'          => ['nullable', 'integer'],
        ]);

        $update = [];

        if (array_key_exists('scope_name', $v) || array_key_exists('title', $v)) {
            $update['scope_name'] = $v['scope_name'] ?? $v['title'];
        }
        if (array_key_exists('scope_description', $v) || array_key_exists('description', $v)) {
            $update['scope_description'] = $v['scope_description'] ?? $v['description'];
        }
        foreach (['start_date','end_date','priority','owner_id'] as $field) {
            if (array_key_exists($field, $v)) {
                $update[$field] = $v[$field];
            }
        }

        if (empty($update)) {
            return response()->json($scope->fresh('tasks')); // nothing to change
        }

        $scope->update($update);
        $scope = $scope->fresh('tasks');
        $scope->title       = $scope->scope_name;
        $scope->description = $scope->scope_description;

        return response()->json($scope);
    }

    /**
     * Delete a scope (cascade deletes tasks if FK set in DB).
     * DELETE /api/progress/scope/{scopeId}
     */
    public function deleteScope(int $scopeId)
    {
        $scope = ProgressScope::find($scopeId);
        if (!$scope) {
            return response()->json(['message' => 'Scope not found'], 404);
        }

        $scope->delete();
        return response()->json(['success' => true]);
    }

    // List tasks in a scope
    public function indexTasks(Request $request, int $quotation, int $scope)
    {
        // optional safety: ensure scope belongs to quotation
        $exists = \App\Models\ProgressScope::where('id', $scope)
            ->where('id_client_quotation', $quotation)->exists();
        if (!$exists) {
            return response()->json(['message' => 'Scope not found for this quotation'], 404);
        }

        $status = $request->query('status');

        $tasks = \App\Models\ProgressTask::where('id_scope', $scope)
            ->when($status, fn($q) => $q->where('status', $status))
            ->orderBy('expected_completion_date')->orderBy('id')
            ->get();

        return response()->json($tasks);
    }

    // Create task
    public function storeTask(Request $request, int $quotation, int $scope)
    {
        $scopeRow = \App\Models\ProgressScope::where('id', $scope)
            ->where('id_client_quotation', $quotation)->first();
        if (!$scopeRow) {
            return response()->json(['message' => 'Scope not found for this quotation'], 404);
        }

        $data = $request->validate([
            'task_name'                => ['required', 'string', 'max:255'],
            'task_description'         => ['nullable', 'string'],
            'status'                   => ['nullable', \Illuminate\Validation\Rule::in(['pending','in_progress','completed','delayed'])],
            'assigned_by'              => ['nullable', 'string', 'max:50'],
            'assigned_to'              => ['nullable', 'string', 'max:50'],
            'expected_completion_date' => ['nullable', 'date'],
            'actual_completion_date'   => ['nullable', 'date'],
            'progress_percentage'      => ['nullable', 'integer', 'min:0', 'max:100'],
            'remarks'                  => ['nullable', 'string'],
        ]);

        $task = \App\Models\ProgressTask::create(array_merge($data, [
            'id_scope' => $scope,                    // <-- use the scope id, not quotation
            'status'   => $data['status'] ?? 'pending',
        ]));

        return response()->json($task, 201);
    }

    // Update task
    public function updateTask(Request $request, int $quotation, int $scope, int $task)
    {
        $taskRow = \App\Models\ProgressTask::where('id', $task)
            ->where('id_scope', $scope)->first();
        if (!$taskRow) {
            return response()->json(['message' => 'Task not found for this scope'], 404);
        }

        $data = $request->validate([
            'task_name'                => ['sometimes', 'string', 'max:255'],
            'task_description'         => ['nullable', 'string'],
            'status'                   => ['sometimes', \Illuminate\Validation\Rule::in(['pending','in_progress','completed','delayed'])],
            'assigned_by'              => ['nullable', 'string', 'max:50'],
            'assigned_to'              => ['nullable', 'string', 'max:50'],
            'expected_completion_date' => ['nullable', 'date'],
            'actual_completion_date'   => ['nullable', 'date'],
            'progress_percentage'      => ['nullable', 'integer', 'min:0', 'max:100'],
            'remarks'                  => ['nullable', 'string'],
        ]);

        if (($data['status'] ?? null) === 'completed' && empty($data['actual_completion_date'])) {
            $data['actual_completion_date'] = now()->toDateString();
        }

        $taskRow->update($data);
        return response()->json($taskRow->fresh());
    }

    // Delete task
    public function destroyTask(int $quotation, int $scope, int $task)
    {
        $taskRow = \App\Models\ProgressTask::where('id', $task)
            ->where('id_scope', $scope)->first();
        if (!$taskRow) {
            return response()->json(['message' => 'Task not found for this scope'], 404);
        }

        $taskRow->delete();
        return response()->json(['success' => true]);
    }

    // Optional: PATCH status endpoint
    public function updateTaskStatus(Request $request, int $quotation, int $scope, int $task)
    {
        $taskRow = \App\Models\ProgressTask::where('id', $task)
            ->where('id_scope', $scope)->first();
        if (!$taskRow) return response()->json(['message' => 'Task not found'], 404);

        $data = $request->validate([
            'status' => ['required', \Illuminate\Validation\Rule::in(['pending','in_progress','completed','delayed'])]
        ]);

        if ($data['status'] === 'completed' && !$taskRow->actual_completion_date) {
            $taskRow->actual_completion_date = now()->toDateString();
        }
        $taskRow->status = $data['status'];
        $taskRow->save();

        return response()->json($taskRow->fresh());
    }

}
