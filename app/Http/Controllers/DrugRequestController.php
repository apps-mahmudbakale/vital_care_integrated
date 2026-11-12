<?php

namespace App\Http\Controllers;

use App\Models\DrugRequest;
use Illuminate\Http\Request;

class DrugRequestController extends Controller
{
    public function index()
    {
        $pendingCount  = DrugRequest::where('status', 'pending')->count();
        $packagedCount = DrugRequest::whereIn('status', ['packaged'])->count();

        return view('drug-requests.index', compact('pendingCount', 'packagedCount'));
    }

    /**
     * AJAX: return the pending-requests partial for Tab 1.
     */
    public function pending(\Illuminate\Http\Request $request)
    {
        $search = $request->get('search');

        $drugRequests = DrugRequest::with(['patient.user', 'drug', 'generic', 'user', 'store'])
            ->where('status', 'pending')
            ->when($search, function ($q) use ($search) {
                $q->whereHas('patient.user', fn($u) => $u->where('firstname', 'like', "%$search%")
                    ->orWhere('lastname', 'like', "%$search%"))
                  ->orWhereHas('generic', fn($g) => $g->where('name', 'like', "%$search%"))
                  ->orWhere('bill_ref', 'like', "%$search%");
            })
            ->orderBy('created_at', 'desc')
            ->paginate(15)
            ->withQueryString();

        return view('drug-requests.partials.pending-requests', compact('drugRequests'));
    }

    /**
     * AJAX: return the packaged/awaiting-collection partial for Tab 2.
     */
    public function packaged(\Illuminate\Http\Request $request)
    {
        $search = $request->get('search');

        $drugRequests = DrugRequest::with(['patient.user', 'drug', 'generic', 'user', 'store'])
            ->where('status', 'packaged')
            ->when($search, function ($q) use ($search) {
                $q->whereHas('patient.user', fn($u) => $u->where('firstname', 'like', "%$search%")
                    ->orWhere('lastname', 'like', "%$search%"))
                  ->orWhereHas('generic', fn($g) => $g->where('name', 'like', "%$search%"))
                  ->orWhere('bill_ref', 'like', "%$search%");
            })
            ->orderBy('updated_at', 'desc')
            ->paginate(15)
            ->withQueryString();

        return view('drug-requests.partials.packaged-requests', compact('drugRequests'));
    }

    /**
     * AJAX: return unread/pending badge count as JSON.
     */
    public function pendingCount()
    {
        return response()->json([
            'pending'  => DrugRequest::where('status', 'pending')->count(),
            'packaged' => DrugRequest::where('status', 'packaged')->count(),
        ]);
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
            'status' => 'required|in:pending,packaged,done,cancelled',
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
            'items.*.status' => 'required|in:packaged,cancelled,pending,partially_fulfilled',
            'items.*.batch_id' => 'required_if:items.*.status,packaged|nullable|exists:drug_batches,id',
            'items.*.quantity' => 'required_if:items.*.status,packaged|nullable|integer|min:1',
            'items.*.allocations' => 'nullable|array',
            'items.*.allocations.*.batch_id' => 'required_without:items.*.batch_id|exists:drug_batches,id',
            'items.*.allocations.*.quantity' => 'required_without:items.*.batch_id|integer|min:1',
            'items.*.notes' => 'nullable|string',
        ]);

        \DB::transaction(function() use ($request) {
            foreach ($request->items as $itemData) {
                if ($itemData['status'] === 'pending') continue;

                $itemRequest = DrugRequest::findOrFail($itemData['request_id']);

                if ($itemData['status'] === 'cancelled') {
                    $itemRequest->update(['status' => 'cancelled', 'notes' => $itemData['notes']]);

                    // Record audit log for cancellation
                    try {
                        \App\Services\PharmacyAuditService::logPrescriptionCancelled($itemRequest->id, $itemRequest->patient_id, $itemData['notes']);
                    } catch (\Throwable $e) {
                        \Log::warning('PharmacyAuditLog failed: ' . $e->getMessage());
                    }

                    continue;
                }

                // Outstanding quantity still to be fulfilled
                $outstanding = $itemRequest->outstanding_quantity;

                if ($outstanding <= 0) {
                    // Already fully fulfilled
                    if ($itemRequest->status !== 'packaged') {
                        $itemRequest->update(['status' => 'packaged']);
                    }
                    continue;
                }

                // Build allocation list
                $allocations = [];
                if (!empty($itemData['allocations']) && is_array($itemData['allocations'])) {
                    foreach ($itemData['allocations'] as $alloc) {
                        $batch = \App\Models\DrugBatch::findOrFail($alloc['batch_id']);
                        $qty = (int)($alloc['quantity'] ?? 0);
                        if ($qty > 0) {
                            $allocations[] = ['batch' => $batch, 'quantity' => $qty];
                        }
                    }
                } elseif (!empty($itemData['batch_id'])) {
                    $batch = \App\Models\DrugBatch::findOrFail($itemData['batch_id']);
                    $qty = (int)($itemData['quantity'] ?? $itemRequest->quantity);
                    if ($qty > 0) {
                        $allocations[] = ['batch' => $batch, 'quantity' => $qty];
                    }
                }

                // Sort allocations by expiry date ascending (FEFO)
                usort($allocations, function ($a, $b) {
                    return $a['batch']->expiry_date <=> $b['batch']->expiry_date;
                });

                // Allocate across batches
                $totalAllocated = 0;
                $remaining = $outstanding;

                foreach ($allocations as $alloc) {
                    if ($remaining <= 0) break;

                    $batch = $alloc['batch'];
                    $qty = min($alloc['quantity'], $remaining);

                    // Validate batch is not expired
                    if ($batch->expiry_date < now()->startOfDay()) {
                        throw new \Exception("Cannot select expired batch for " . ($itemRequest->generic->name ?? $itemRequest->drug->name));
                    }

                    // Validate available quantity
                    if ($batch->quantity < $qty) {
                        throw new \Exception("Insufficient stock in selected batch for " . ($itemRequest->generic->name ?? $itemRequest->drug->name));
                    }

                    // Decrement stock with row locking
                    $batch->locking()->decrement('quantity', $qty);

                    // Record stock movement
                    \App\Models\StockMovement::create([
                        'drug_batch_id' => $batch->id,
                        'drug_request_id' => $itemRequest->id,
                        'patient_id' => $itemRequest->patient_id,
                        'type' => 'dispense',
                        'quantity' => $qty,
                        'balance_after' => $batch->quantity - $qty,
                        'user_id' => auth()->id(),
                        'reference' => $itemRequest->bill_ref,
                        'notes' => $itemData['notes'] ?? 'Prescription dispensed',
                    ]);

                    $totalAllocated += $qty;
                    $remaining -= $qty;
                }

                if ($totalAllocated > 0) {
                    $itemRequest->update([
                        'fulfilled_quantity' => ($itemRequest->fulfilled_quantity ?? 0) + $totalAllocated,
                        'notes' => $itemData['notes'],
                    ]);

                    $itemRequest->refreshStatus();

                    // Send pharmacy notification for dispensing
                    $itemRequest->sendPharmacyNotification(\App\Notifications\PharmacyNotification::DISPENSED);

                    // Record audit log for dispensing
                    try {
                        \App\Services\PharmacyAuditService::logDispensing(
                            $itemRequest->id,
                            $itemRequest->patient_id,
                            $totalAllocated,
                            $allocations
                        );
                    } catch (\Throwable $e) {
                        \Log::warning('PharmacyAuditLog failed: ' . $e->getMessage());
                    }

                    // Create billing record at packaging stage (only once, only if not already billed)
                    $price = 0;
                    if ($itemRequest->drug) {
                        $price = $itemRequest->drug->getPriceForPatient($itemRequest->patient);
                    } elseif ($itemRequest->generic && $itemRequest->generic->drugs()->exists()) {
                        $price = $itemRequest->generic->drugs()->first()->getPriceForPatient($itemRequest->patient);
                    }

                    $existingBilling = \App\Models\Billing::where('bill_ref', $itemRequest->bill_ref)
                        ->where('service', 'LIKE', 'pharmacy:%')
                        ->first();

                    if (!$existingBilling) {
                        \App\Models\Billing::create([
                            'service'    => 'pharmacy:' . ($itemRequest->generic->name ?? $itemRequest->drug->name ?? 'Medication'),
                            'service_id' => $itemRequest->drug_id ?: ($itemRequest->generic ? $itemRequest->generic->id : null),
                            'user_id'    => $itemRequest->patient_id,
                            'quantity'   => $totalAllocated,
                            'amount'     => $price * $totalAllocated,
                            'bill_ref'   => $itemRequest->bill_ref,
                            'payer_id'   => $itemRequest->patient_id,
                            'status'     => 0, // Unpaid
                        ]);
                    } else {
                        // Update existing billing for partial fulfilment
                        $existingBilling->update([
                            'quantity' => $existingBilling->quantity + $totalAllocated,
                            'amount'   => $existingBilling->amount + ($price * $totalAllocated),
                        ]);
                    }
                }
            }
        });

        return redirect()->back()->with('success', 'Prescription(s) processed successfully.');
    }

    public function collect(DrugRequest $drugRequest)
    {
        // Only allow collection when fully fulfilled
        if ($drugRequest->outstanding_quantity > 0) {
            return redirect()->back()->with('error', 'Cannot collect: medication has not been fully fulfilled yet.');
        }

        // Mark as done/collected - only if status is packaged
        if ($drugRequest->status !== 'packaged') {
            return redirect()->back()->with('error', 'This prescription is not in packaged status.');
        }

        $drugRequest->update([
            'status' => 'done',
            'collected_at' => now(),
        ]);

        // Update associated queue entry if it exists
        if ($drugRequest->queue_entry_id) {
            $queueEntry = \App\Models\QueueEntry::find($drugRequest->queue_entry_id);
            if ($queueEntry) {
                $queueEntry->update(['status' => 'completed', 'completion_time' => now()]);
            }
        }

        // Send pharmacy notification for collection
        $drugRequest->sendPharmacyNotification(\App\Notifications\PharmacyNotification::COLLECTED);

        // Record audit log for collection
        try {
            \App\Services\PharmacyAuditService::logCollection($drugRequest->id, $drugRequest->patient_id, $drugRequest->quantity);
        } catch (\Throwable $e) {
            \Log::warning('PharmacyAuditLog failed: ' . $e->getMessage());
        }

        return redirect()->back()->with('success', 'Medication collected successfully.');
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
