<?php

namespace App\Http\Controllers;

use App\Models\ClientQuotation;
use App\Models\FinanceIncident;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FinanceController extends Controller
{
    // ✅ GET /api/quotations/{id}/finance/summary
    public function summary($id)
    {
        $quotation = ClientQuotation::findOrFail($id);

        $totalIn  = FinanceIncident::where('quotation_id', $id)->where('type', 'in')->sum('amount');
        $totalOut = FinanceIncident::where('quotation_id', $id)->where('type', 'out')->sum('amount');

        return response()->json([
            'expected_budget' => $quotation->expected_budget ?? 0,
            'total_in' => $totalIn,
            'total_out' => $totalOut,
            'balance' => ($quotation->expected_budget ?? 0) - ($totalOut - $totalIn),
        ]);
    }

    // ✅ POST /api/quotations/{id}/finance/summary
    public function updateSummary(Request $request, $id)
    {
        $quotation = ClientQuotation::findOrFail($id);

        $validated = $request->validate([
            'expected_budget' => 'required|numeric|min:0'
        ]);

        $quotation->expected_budget = $validated['expected_budget'];
        $quotation->save();

        return response()->json([
            'success' => true,
            'message' => 'Expected budget updated successfully.',
            'expected_budget' => $quotation->expected_budget,
        ]);
    }

    // ✅ GET /api/quotations/{id}/finance
    public function list(Request $request, $id)
    {
        $incidents = FinanceIncident::where('quotation_id', $id)
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return response()->json($incidents);
    }

    // ✅ POST /api/quotations/{id}/finance
    public function store(Request $request, $id)
    {
        $validated = $request->validate([
            'invoice_number' => 'required|string|max:255',
            'purpose' => 'nullable|string|max:500',
            'type' => 'required|in:in,out',
            'amount' => 'required|numeric|min:0',
            'status' => 'required|in:pending,approved,paid',
            'received_at' => 'nullable|date'
        ]);

        $validated['quotation_id'] = $id;
        $validated['created_by'] = Auth::id();

        $incident = FinanceIncident::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Finance incident created successfully.',
            'data' => $incident
        ]);
    }
}
