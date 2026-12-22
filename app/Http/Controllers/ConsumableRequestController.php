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
            'status' => 'required|in:pending,packaged,done,cancelled',
            'notes' => 'nullable|string',
        ]);

        $consumableRequest->update($request->only(['quantity', 'status', 'notes']));

        return redirect()->back()->with('success', 'Request updated successfully.');
    }

    public function destroy(ConsumableRequest $consumableRequest)
    {
        // Deletion is disabled: requests are cancelled so charges can be reversed.
        return $this->cancelRequest($consumableRequest, request('reason'));
    }

    /** Mark a packaged request as collected/done. */
    public function complete(ConsumableRequest $consumableRequest)
    {
        if ($consumableRequest->status !== 'packaged') {
            return redirect()->back()->with('error', 'Only packaged requests can be completed.');
        }

        $consumableRequest->update(['status' => 'done']);

        return redirect()->back()->with('success', 'Request marked as done.');
    }

    /** Cancel a request and reverse its billing charge (auto-refund if paid). */
    public function cancel(ConsumableRequest $consumableRequest, Request $request)
    {
        return $this->cancelRequest($consumableRequest, $request->input('reason'));
    }

    /** Send a packaged request back to pending, restoring stock and voiding charges. */
    public function returnToPending(ConsumableRequest $consumableRequest)
    {
        if ($consumableRequest->status !== 'packaged') {
            return redirect()->back()->with('error', 'Only packaged requests can be returned.');
        }

        DB::transaction(function () use ($consumableRequest) {
            $this->restoreBatch($consumableRequest);
            $consumableRequest->update(['status' => 'pending', 'batch_id' => null]);
            $this->voidCharges($consumableRequest);
        });

        return redirect()->back()->with('success', 'Request returned to pending.');
    }

    private function cancelRequest(ConsumableRequest $consumableRequest, ?string $reason): \Illuminate\Http\RedirectResponse
    {
        if (in_array($consumableRequest->status, ['done', 'cancelled'], true)) {
            return redirect()->back()->with('error', 'This request can no longer be cancelled.');
        }

        DB::transaction(function () use ($consumableRequest, $reason) {
            // Packaged items go back on the shelf before the charge is voided.
            if ($consumableRequest->status === 'packaged') {
                $this->restoreBatch($consumableRequest);
            }

            $consumableRequest->update([
                'status' => 'cancelled',
                'cancellation_reason' => $reason,
            ]);

            $this->voidCharges($consumableRequest);
        });

        $this->closeQueueIfSettled($consumableRequest->bill_ref);

        return redirect()->back()->with('success', 'Request cancelled and charges reversed.');
    }

    private function restoreBatch(ConsumableRequest $itemRequest): void
    {
        if (! $itemRequest->batch_id) {
            return;
        }

        $batch = ConsumableBatch::find($itemRequest->batch_id);
        if ($batch) {
            $batch->increment('quantity', (int) $itemRequest->quantity);
        }
    }

    private function voidCharges(ConsumableRequest $itemRequest): void
    {
        app(\App\Services\Billing\RequestChargeService::class)->voidForBillRef(
            $itemRequest->bill_ref,
            'consumable',
            $itemRequest->cancellation_reason,
            $itemRequest->consumable_id
        );
    }

    private function closeQueueIfSettled(string $billRef): void
    {
        if (ConsumableRequest::where('bill_ref', $billRef)->where('status', 'pending')->exists()) {
            return;
        }

        app(\App\Services\QueueService::class)->closeServiceLines('consumables', $billRef);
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

            // Patient-payable price for this item under their active plan
            $item->price = $item->patient
                ? app(\App\Services\Billing\BillingService::class)->priceFor($item->consumable, $item->patient, (int) $item->quantity)->payable
                : ($item->consumable->price ?? 0);
        });

        return view('consumable-requests.fill-modal', compact('consumableRequest', 'items'));
    }

    public function dispense(Request $request)
    {
        $request->validate([
            'items' => 'required|array',
            'items.*.request_id' => 'required|exists:consumable_requests,id',
            'items.*.status' => 'required|in:packaged,cancelled,pending',
            'items.*.batch_id' => 'required_if:items.*.status,packaged|nullable|exists:consumable_batches,id',
            'items.*.quantity' => 'required_if:items.*.status,packaged|integer|min:1',
            'items.*.notes' => 'nullable|string',
        ]);

        DB::transaction(function() use ($request) {
            foreach ($request->items as $itemData) {
                if ($itemData['status'] === 'pending') continue;

                $itemRequest = ConsumableRequest::findOrFail($itemData['request_id']);
                $qtyToDispense = $itemData['quantity'] ?? $itemRequest->quantity;
                
                if ($itemData['status'] == 'packaged') {
                    $batch = ConsumableBatch::findOrFail($itemData['batch_id']);

                    if ($batch->quantity < $qtyToDispense) {
                        throw new \Exception("Insufficient stock in selected batch for " . $itemRequest->consumable->name);
                    }

                    // Decrement stock
                    $batch->decrement('quantity', $qtyToDispense);

                    $itemRequest->update([
                        'status' => 'packaged',
                        'batch_id' => $batch->id,
                        'quantity' => $qtyToDispense,
                        'notes' => $itemData['notes'],
                        'store_id' => $batch->store_id, // Track which store fulfilled it
                    ]);

                    // Charge via the pricing engine (plan tariff + co-pay applied)
                    app(\App\Services\Billing\BillingService::class)->createCharge(
                        $itemRequest->consumable,
                        'consumable',
                        $itemRequest->bill_ref,
                        $itemRequest->patient,
                        (int) $qtyToDispense
                    );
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
