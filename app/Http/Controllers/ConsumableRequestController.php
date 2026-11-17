<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Models\ConsumableRequest;
use App\Models\ConsumableBatch;
use App\Models\Billing;
use Illuminate\Support\Facades\DB;

class ConsumableRequestController extends Controller
{
    public function index()
    {
        $requests = ConsumableRequest::with(['patient.user', 'consumable.category', 'user', 'store'])
            ->latest()
            ->paginate(20);
            
        return view('consumable-requests.index', compact('requests'));
    }

    public function create($patient)
    {
        $patient = \App\Models\Patient::findOrFail($patient);
        return view('consumable-requests.create', compact('patient'));
    }

    public function store(Request $request)
    {
        // Handled by Livewire
        return redirect()->back();
    }

    public function show(ConsumableRequest $consumableRequest)
    {
        $consumableRequest->load(['patient.user', 'consumable.category', 'user', 'store']);
        
        $siblings = collect();
        if (request('by_ref')) {
            $query = ConsumableRequest::where('bill_ref', $consumableRequest->bill_ref);
            if (request('items')) {
                $ids = explode(',', request('items'));
                $query->whereIn('id', $ids);
            }
            $siblings = $query->with(['consumable', 'user', 'store'])->get();
        }

        if (request()->ajax()) {
            return view('consumable-requests.show-modal', compact('consumableRequest', 'siblings'));
        }
        
        return view('consumable-requests.show', compact('consumableRequest', 'siblings'));
    }

    public function edit(ConsumableRequest $consumableRequest)
    {
        if (request()->ajax()) {
            return view('consumable-requests.edit-modal', compact('consumableRequest'));
        }
        return view('consumable-requests.edit', compact('consumableRequest'));
    }

    public function update(Request $request, ConsumableRequest $consumableRequest)
    {
        $request->validate([
            'quantity' => 'required|integer|min:1',
            'status' => 'required|in:pending,dispensed,cancelled',
            'notes' => 'nullable|string',
        ]);

        $consumableRequest->update($request->only(['quantity', 'status', 'notes']));

        return redirect()->back()->with('success', 'Request updated successfully.');
    }

    public function destroy(ConsumableRequest $consumableRequest)
    {
        if (request('bulk_ids')) {
            $ids = explode(',', request('bulk_ids'));
            ConsumableRequest::whereIn('id', $ids)->delete();
        } else {
            $consumableRequest->delete();
        }
        
        return redirect()->back()->with('success', 'Request deleted successfully.');
    }

    public function fill(ConsumableRequest $consumableRequest)
    {
        $items = collect();
        
        if (request('by_ref')) {
            $query = ConsumableRequest::where('bill_ref', $consumableRequest->bill_ref)
                ->where('status', 'pending');
            
            if (request('items')) {
                $ids = explode(',', request('items'));
                $query->whereIn('id', $ids);
            }

            $items = $query->with(['consumable', 'patient'])->get();
        } else {
            $items->push($consumableRequest);
        }

        $items->each(function($item) {
            $item->batches = ConsumableBatch::where('consumable_id', $item->consumable_id)
                ->where('quantity', '>', 0)
                ->where('expiry_date', '>', now())
                ->orderBy('expiry_date', 'asc')
                ->get();

            // Price calculation (can be extended with HMO logic later)
            $item->price = $item->consumable->price ?? 0;
        });

        return view('consumable-requests.fill-modal', compact('consumableRequest', 'items'));
    }

    public function dispense(Request $request)
    {
        $request->validate([
            'items' => 'required|array',
            'items.*.request_id' => 'required|exists:consumable_requests,id',
            'items.*.status' => 'required|in:dispensed,cancelled,pending',
            'items.*.batch_id' => 'required_if:items.*.status,dispensed|nullable|exists:consumable_batches,id',
            'items.*.quantity' => 'required_if:items.*.status,dispensed|integer|min:1',
            'items.*.notes' => 'nullable|string',
        ]);

        DB::transaction(function() use ($request) {
            foreach ($request->items as $itemData) {
                if ($itemData['status'] === 'pending') continue;

                $itemRequest = ConsumableRequest::findOrFail($itemData['request_id']);
                $qtyToDispense = $itemData['quantity'] ?? $itemRequest->quantity;
                
                if ($itemData['status'] == 'dispensed') {
                    $batch = ConsumableBatch::findOrFail($itemData['batch_id']);
                    
                    if ($batch->quantity < $qtyToDispense) {
                        throw new \Exception("Insufficient stock in selected batch for " . $itemRequest->consumable->name);
                    }

                    // Decrement stock
                    $batch->decrement('quantity', $qtyToDispense);
                    
                    $itemRequest->update([
                        'status' => 'dispensed',
                        'quantity' => $qtyToDispense,
                        'notes' => $itemData['notes'],
                        'store_id' => $batch->store_id, // Track which store fulfilled it
                    ]);

                    // Create billing record
                    $price = $itemRequest->consumable->price ?? 0;

                    Billing::create([
                        'service'    => 'consumable:' . $itemRequest->consumable->name,
                        'service_id' => $itemRequest->consumable_id,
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

        // Close the store wait once nothing on that bill is still pending
        $billRefs = ConsumableRequest::whereIn('id', collect($request->items)->pluck('request_id'))->pluck('bill_ref');

        foreach ($billRefs as $billRef) {
            if (ConsumableRequest::where('bill_ref', $billRef)->where('status', 'pending')->exists()) {
                continue;
            }

            app(\App\Services\QueueService::class)->closeServiceLines('consumables', $billRef);
        }

        return redirect()->back()->with('success', 'Requests processed successfully.');
    }
}
