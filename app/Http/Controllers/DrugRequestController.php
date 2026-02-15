<?php

namespace App\Http\Controllers;

use App\Models\DrugRequest;
use Illuminate\Http\Request;

class DrugRequestController extends Controller
{
    public function index()
    {
        $drugRequests = DrugRequest::with(['patient.user', 'drug', 'generic', 'user', 'store'])
            ->latest()
            ->paginate(20);
            
        return view('drug-requests.index', compact('drugRequests'));
    }

    public function create($patient)
    {
        $patient = \App\Models\Patient::findOrFail($patient);
        return view('drug-requests.create', compact('patient'));
    }

    public function store(Request $request)
    {
        // This is handled by the Livewire component
        return redirect()->back();
    }

    public function show(DrugRequest $drugRequest)
    {
        $drugRequest->load(['patient.user', 'drug', 'generic', 'user', 'store']);
        
        $siblings = collect();
        if (request('by_ref')) {
            $query = DrugRequest::where('bill_ref', $drugRequest->bill_ref);
            if (request('items')) {
                $ids = explode(',', request('items'));
                $query->whereIn('id', $ids);
            }
            $siblings = $query->with(['drug', 'generic', 'user', 'store'])->get();
        }

        if (request()->ajax()) {
            return view('drug-requests.show-modal', compact('drugRequest', 'siblings'));
        }
        
        return view('drug-requests.show', compact('drugRequest', 'siblings'));
    }

    public function edit(DrugRequest $drugRequest)
    {
        if (request()->ajax()) {
            return view('drug-requests.edit-modal', compact('drugRequest'));
        }
        
        return view('drug-requests.edit', compact('drugRequest'));
    }

    public function update(Request $request, DrugRequest $drugRequest)
    {
        $request->validate([
            'quantity' => 'required|integer|min:1',
            'dosage' => 'required|string',
            'frequency' => 'required|string',
            'duration' => 'required|integer|min:1',
            'duration_unit' => 'required|in:days,weeks,months',
            'status' => 'required|in:pending,dispensed,cancelled',
        ]);

        $drugRequest->update($request->only([
            'quantity', 'dosage', 'frequency', 'duration', 
            'duration_unit', 'notes', 'status'
        ]));

        return redirect()->back()->with('success', 'Drug request updated successfully.');
    }

    public function print(DrugRequest $drugRequest)
    {
        $drugRequest->load(['patient.user', 'drug', 'generic', 'user']);
        
        $siblings = collect();
        if (request('by_ref')) {
            $query = DrugRequest::where('bill_ref', $drugRequest->bill_ref);
            if (request('items')) {
                $ids = explode(',', request('items'));
                $query->whereIn('id', $ids);
            }
            $siblings = $query->with(['drug', 'generic', 'user', 'store'])->get();
        }

        return view('drug-requests.print', compact('drugRequest', 'siblings'));
    }

    public function fill(DrugRequest $drugRequest)
    {
        $drugRequest->load(['patient.user', 'drug', 'generic']);
        
        $items = collect();
        
        if (request('by_ref')) {
            $query = DrugRequest::where('bill_ref', $drugRequest->bill_ref)
                ->where('status', 'pending');
            
            if (request('items')) {
                $ids = explode(',', request('items'));
                $query->whereIn('id', $ids);
            }

            $items = $query->with(['drug', 'generic'])->get();
        } else {
            $items->push($drugRequest);
        }

        $items->each(function($item) {
            // Get available batches for this drug
            $drugId = $item->drug_id ?: ($item->generic ? $item->generic->drugs()->pluck('id')->toArray() : []);
            
            $item->batches = \App\Models\DrugBatch::whereIn('drug_id', (array)$drugId)
                ->where('quantity', '>', 0)
                ->where('expiry_date', '>', now())
                ->orderBy('expiry_date', 'asc')
                ->get();

            // Calculate price for this specific patient
            $item->price = 0;
            if ($item->drug) {
                $item->price = $item->drug->getPriceForPatient($item->patient);
            } elseif ($item->generic && $item->generic->drugs()->exists()) {
                $item->price = $item->generic->drugs()->first()->getPriceForPatient($item->patient);
            }
        });

        return view('drug-requests.fill-modal', compact('drugRequest', 'items'));
    }

    public function dispense(Request $request, DrugRequest $drugRequest)
    {
        $request->validate([
            'items' => 'required|array',
            'items.*.request_id' => 'required|exists:drug_requests,id',
            'items.*.status' => 'required|in:dispensed,cancelled,pending',
            'items.*.batch_id' => 'required_if:items.*.status,dispensed|nullable|exists:drug_batches,id',
            'items.*.quantity' => 'required_if:items.*.status,dispensed|integer|min:1',
            'items.*.notes' => 'nullable|string',
        ]);

        \DB::transaction(function() use ($request) {
            foreach ($request->items as $itemData) {
                if ($itemData['status'] === 'pending') continue;

                $itemRequest = DrugRequest::findOrFail($itemData['request_id']);
                $qtyToDispense = $itemData['quantity'] ?? $itemRequest->quantity;
                
                if ($itemData['status'] == 'dispensed') {
                    $batch = \App\Models\DrugBatch::findOrFail($itemData['batch_id']);
                    
                    if ($batch->quantity < $qtyToDispense) {
                        throw new \Exception("Insufficient stock in selected batch for " . ($itemRequest->generic->name ?? $itemRequest->drug->name));
                    }

                    // Decrement stock
                    $batch->decrement('quantity', $qtyToDispense);
                    
                    $itemRequest->update([
                        'status' => 'dispensed',
                        'quantity' => $qtyToDispense,
                        'notes' => $itemData['notes'],
                    ]);

                    // Create billing record
                    $price = 0;
                    if ($itemRequest->drug) {
                        $price = $itemRequest->drug->getPriceForPatient($itemRequest->patient);
                    } elseif ($itemRequest->generic && $itemRequest->generic->drugs()->exists()) {
                        $price = $itemRequest->generic->drugs()->first()->getPriceForPatient($itemRequest->patient);
                    }

                    \App\Models\Billing::create([
                        'service'    => 'pharmacy:' . ($itemRequest->generic->name ?? $itemRequest->drug->name ?? 'Medication'),
                        'service_id' => $itemRequest->drug_id ?: ($itemRequest->generic ? $itemRequest->generic->id : null),
                        'user_id'    => $itemRequest->patient_id,
                        'quantity'   => $qtyToDispense,
                        'amount'     => $price * $qtyToDispense,
                        'bill_ref'   => $itemRequest->bill_ref,
                        'payer_id'   => $itemRequest->patient_id,
                        'status'     => 0, // Unpaid
                    ]);
                } else {
                    $itemRequest->update(['status' => 'cancelled', 'notes' => $itemData['notes']]);
                }
            }
        });

        return redirect()->back()->with('success', 'Prescription(s) processed successfully.');
    }

    public function destroy(DrugRequest $drugRequest)
    {
        if (request('bulk_ids')) {
            $ids = explode(',', request('bulk_ids'));
            DrugRequest::whereIn('id', $ids)->delete();
        } else {
            $drugRequest->delete();
        }
        
        return redirect()->back()->with('drug_request_deleted', true);
    }
}
