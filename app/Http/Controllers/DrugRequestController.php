<?php

namespace App\Http\Controllers;

use App\Models\DrugGeneric;
use App\Models\DrugRequest;
use App\Models\Patient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class DrugRequestController extends Controller
{
    public function index()
    {
        $pendingCount  = DrugRequest::where('status', 'pending')->count();
        $packagedCount = DrugRequest::where('status', 'packaged')->count();
        $historyCount  = DrugRequest::whereIn('status', ['done', 'cancelled'])->count();
        $branches      = $this->filterBranches();

        return view('drug-requests.index', compact('pendingCount', 'packagedCount', 'historyCount', 'branches'));
    }

    /**
     * AJAX: return the pending-requests partial for Tab 1.
     */
    public function pending(\Illuminate\Http\Request $request)
    {
        $filters = $this->tabFilters($request);

        $drugRequests = $this->applyTabFilters(
                DrugRequest::with(['patient.user', 'drug', 'generic', 'user', 'store'])->where('status', 'pending'),
                $filters
            )
            ->orderBy('created_at', 'desc')
            ->paginate(15)
            ->withQueryString();

        return view('drug-requests.partials.pending-requests', [
            'drugRequests' => $drugRequests,
            'filters'      => $filters,
            'branches'     => $this->filterBranches(),
        ]);
    }

    /**
     * AJAX: return the packaged/awaiting-collection partial for Tab 2.
     */
    public function packaged(\Illuminate\Http\Request $request)
    {
        $filters = $this->tabFilters($request);

        $drugRequests = $this->applyTabFilters(
                DrugRequest::with(['patient.user', 'drug', 'generic', 'user', 'store'])->where('status', 'packaged'),
                $filters
            )
            ->orderBy('updated_at', 'desc')
            ->paginate(15)
            ->withQueryString();

        return view('drug-requests.partials.packaged-requests', [
            'drugRequests' => $drugRequests,
            'filters'      => $filters,
            'branches'     => $this->filterBranches(),
        ]);
    }

    /**
     * AJAX: return completed/cancelled requests for the History tab.
     */
    public function history(\Illuminate\Http\Request $request)
    {
        $filters = $this->tabFilters($request);

        $drugRequests = $this->applyTabFilters(
                DrugRequest::with(['patient.user', 'drug', 'generic', 'user', 'store'])->whereIn('status', ['done', 'cancelled']),
                $filters
            )
            ->orderBy('updated_at', 'desc')
            ->paginate(15)
            ->withQueryString();

        return view('drug-requests.partials.history-requests', [
            'drugRequests' => $drugRequests,
            'filters'      => $filters,
            'branches'     => $this->filterBranches(),
        ]);
    }

    private function tabFilters(\Illuminate\Http\Request $request): array
    {
        return [
            'search'     => (string) $request->input('search', ''),
            'branch_id'  => $request->input('branch_id'),
            'from'       => $request->input('from'),
            'to'         => $request->input('to'),
        ];
    }

    private function applyTabFilters($query, array $filters)
    {
        return $query
            ->when($filters['search'], function ($q) use ($filters) {
                $search = $filters['search'];
                $q->where(function ($w) use ($search) {
                    $w->whereHas('patient.user', fn($u) => $u->where('firstname', 'like', "%$search%")
                        ->orWhere('lastname', 'like', "%$search%"))
                      ->orWhereHas('generic', fn($g) => $g->where('name', 'like', "%$search%"))
                      ->orWhereHas('drug', fn($d) => $d->where('name', 'like', "%$search%"))
                      ->orWhere('bill_ref', 'like', "%$search%");
                });
            })
            ->when($filters['branch_id'], fn($q) => $q->where('branch_id', $filters['branch_id']))
            ->when($filters['from'], fn($q) => $q->whereDate('created_at', '>=', $filters['from']))
            ->when($filters['to'], fn($q) => $q->whereDate('created_at', '<=', $filters['to']));
    }

    private function filterBranches()
    {
        return \App\Models\Branch::orderBy('name')->get(['id', 'name']);
    }

    /**
     * AJAX: return unread/pending badge count as JSON.
     */
    public function pendingCount()
    {
        return response()->json([
            'pending'  => DrugRequest::where('status', 'pending')->count(),
            'packaged' => DrugRequest::where('status', 'packaged')->count(),
            'history'  => DrugRequest::whereIn('status', ['done', 'cancelled'])->count(),
        ]);
    }

    /**
     * AJAX: list drug generics for the request form as JSON.
     */
    public function genericsList(Request $request)
    {
        $q = trim((string) $request->get('q', ''));

        $generics = DrugGeneric::with('category')
            ->when($q, fn ($query) => $query->where('name', 'like', "%$q%"))
            ->orderBy('name')
            ->limit(50)
            ->get()
            ->map(fn ($generic) => [
                'id'       => $generic->id,
                'text'     => $generic->name,
                'name'     => $generic->name,
                'category' => $generic->category?->name,
            ]);

        return response()->json($generics);
    }

    public function create($patient)
    {
        $patient = \App\Models\Patient::findOrFail($patient);
        return view('drug-requests.create', compact('patient'));
    }

    /**
     * Create one or more drug requests for a patient.
     *
     * Used by the "New Request" modal on the pharmacy requests page.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'patient_id'          => ['required', 'exists:patients,id'],
            'rows'                => ['required', 'array', 'min:1'],
            'rows.*.generic_id'   => ['required', 'exists:drug_generics,id'],
            'rows.*.quantity'      => ['required', 'integer', 'min:1'],
            'rows.*.dosage'        => ['required', 'string', 'max:255'],
            'rows.*.frequency'     => ['required', 'string', 'max:255'],
            'rows.*.duration'      => ['required', 'integer', 'min:1'],
            'rows.*.duration_unit' => ['required', 'in:days,weeks,months'],
            'rows.*.store_id'      => ['nullable', 'exists:pharmacy_stores,id'],
            'rows.*.notes'         => ['nullable', 'string'],
        ], [
            'patient_id.required'         => 'Please select a patient.',
            'rows.required'               => 'Add at least one medication.',
            'rows.*.generic_id.required'   => 'Please select a drug for every medication row.',
            'rows.*.quantity.required'     => 'Quantity is required.',
            'rows.*.dosage.required'       => 'Dosage is required.',
            'rows.*.frequency.required'    => 'Frequency is required.',
            'rows.*.duration.required'     => 'Duration is required.',
            'rows.*.duration_unit.required' => 'Duration unit is required.',
        ]);

        $patient = Patient::findOrFail($validated['patient_id']);
        $billRef = 'RX-' . strtoupper(Str::random(6));

        $created = DB::transaction(function () use ($validated, $patient, $billRef) {
            $handler = new \App\Services\ServiceRequestHandler();
            $requests = [];

            foreach ($validated['rows'] as $row) {
                $generic = DrugGeneric::find($row['generic_id']);

                $drugRequest = DrugRequest::create([
                    'patient_id'    => $patient->id,
                    'generic_id'    => $generic->id,
                    'quantity'      => $row['quantity'],
                    'dosage'        => $row['dosage'],
                    'frequency'     => $row['frequency'],
                    'duration'      => $row['duration'],
                    'duration_unit' => $row['duration_unit'],
                    'notes'         => $row['notes'] ?? null,
                    'store_id'      => $row['store_id'] ?? null,
                    'user_id'       => auth()->id(),
                    'bill_ref'      => $billRef,
                    'status'        => 'pending',
                ]);

                // Bill the medication (skipped when no priced drug record matches)
                try {
                    $handler->handleServiceRequest(
                        $generic->name,
                        $patient->id,
                        'pharmacy',
                        $billRef,
                        $row['quantity']
                    );
                } catch (\Throwable $e) {
                    Log::warning('Pharmacy billing failed: ' . $e->getMessage());
                }

                $requests[] = $drugRequest;
            }

            return $requests;
        });

        // Queue entry, notifications and audit trail must never block the request
        foreach ($created as $drugRequest) {
            try {
                app(\App\Services\QueueService::class)
                    ->queueServiceRequest($drugRequest, 'pharmacy', 'bill_ref', auth()->user());
            } catch (\Throwable $e) {
                Log::warning('Pharmacy queue entry failed: ' . $e->getMessage());
            }

            try {
                $drugRequest->sendPharmacyNotification(\App\Notifications\PharmacyNotification::NEW_PRESCRIPTION);
            } catch (\Throwable $e) {
                Log::warning('Pharmacy notification failed: ' . $e->getMessage());
            }

            try {
                \App\Services\PharmacyAuditService::logPrescriptionCreated($drugRequest->id, $patient->id, $billRef);
            } catch (\Throwable $e) {
                Log::warning('PharmacyAuditLog failed: ' . $e->getMessage());
            }
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success'  => true,
                'message'  => 'Drug request submitted.',
                'bill_ref' => $billRef,
            ]);
        }

        return back()->with('success', 'Drug request submitted successfully.');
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
                    $itemRequest->update(['status' => 'cancelled', 'notes' => $itemData['notes'] ?? null]);

                    // Record audit log for cancellation
                    try {
                        \App\Services\PharmacyAuditService::logPrescriptionCancelled($itemRequest->id, $itemRequest->patient_id, $itemData['notes'] ?? null);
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
                $dispensedBranchId = null;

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

                    // Re-read under a row lock so concurrent dispensations can't oversell
                    $batch = \App\Models\DrugBatch::whereKey($batch->id)->lockForUpdate()->firstOrFail();

                    if ($batch->quantity < $qty) {
                        throw new \Exception("Insufficient stock in selected batch for " . ($itemRequest->generic->name ?? $itemRequest->drug->name));
                    }

                    $batch->decrement('quantity', $qty);

                    // Record stock movement
                    \App\Models\StockMovement::create([
                        'drug_batch_id' => $batch->id,
                        'drug_request_id' => $itemRequest->id,
                        'patient_id' => $itemRequest->patient_id,
                        'type' => 'out',
                        'quantity' => $qty,
                        'balance_after' => $batch->quantity,
                        'user_id' => auth()->id(),
                        'reference' => $itemRequest->bill_ref,
                        'notes' => $itemData['notes'] ?? 'Prescription dispensed',
                    ]);

                    $totalAllocated += $qty;
                    $remaining -= $qty;
                    $dispensedBranchId = $batch->branch_id;
                }

                if ($totalAllocated > 0) {
                    $itemRequest->update([
                        'fulfilled_quantity' => ($itemRequest->fulfilled_quantity ?? 0) + $totalAllocated,
                        'notes' => $itemData['notes'] ?? null,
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

                    // Charge at packaging via the pricing engine (plan tariff + co-pay applied)
                    $drugModel = $itemRequest->drug ?? $itemRequest->generic?->drugs()->first();

                    if ($drugModel) {
                        $label = $itemRequest->generic->name ?? $drugModel->name ?? 'Medication';

                        $existingBilling = \App\Models\Billing::where('bill_ref', $itemRequest->bill_ref)
                            ->where('service', 'LIKE', 'pharmacy:%')
                            ->where('service_id', $drugModel->id)
                            ->first();

                        if (!$existingBilling) {
                            app(\App\Services\Billing\BillingService::class)->createCharge(
                                $drugModel,
                                'pharmacy',
                                $itemRequest->bill_ref,
                                $itemRequest->patient,
                                (int) $totalAllocated,
                                ['label' => $label, 'branch_id' => $dispensedBranchId ?? $itemRequest->patient->branch_id]
                            );
                        } else {
                            // Partial fulfilment: re-price the additional units at the same plan
                            $breakdown = app(\App\Services\Billing\BillingService::class)
                                ->priceFor($drugModel, $itemRequest->patient, (int) $totalAllocated);

                            $paid = app(\App\Services\Billing\BillingService::class)->paidTotal($existingBilling);

                            $existingBilling->update([
                                'quantity'        => $existingBilling->quantity + $totalAllocated,
                                'gross_amount'    => (float) $existingBilling->gross_amount + $breakdown->gross,
                                'covered_amount'  => (float) $existingBilling->covered_amount + $breakdown->covered,
                                'payable_amount'  => (float) $existingBilling->payable_amount + $breakdown->payable,
                                'is_insurance_bill' => $existingBilling->is_insurance_bill || $breakdown->anyCovered(),
                                'amount'          => max(0, (float) $existingBilling->payable_amount + $breakdown->payable - $paid),
                            ]);
                        }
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

        // Never complete an unpaid prescription
        if (!$drugRequest->isPaid()) {
            return redirect()->back()->with('error', 'Cannot collect: this prescription has not been paid for.');
        }

        $drugRequest->update([
            'status' => 'done',
            'collected_at' => now(),
        ]);

        app(\App\Services\QueueService::class)
            ->closeServiceLines('pharmacy', $drugRequest->bill_ref, $drugRequest->queue_entry_id);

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

    public function cancel(Request $request, DrugRequest $drugRequest)
    {
        $data = $request->validate(['reason' => 'required|string|max:500']);

        if (in_array($drugRequest->status, ['done', 'cancelled'], true)) {
            return redirect()->back()->with('error', 'This prescription can no longer be cancelled.');
        }

        $alreadyDispensed = (int) ($drugRequest->fulfilled_quantity ?? 0);
        if ($alreadyDispensed > 0) {
            return redirect()->back()->with('error', 'Medication has already been dispensed. Use "Return Drug" instead of cancelling.');
        }

        $drugRequest->update(['status' => 'cancelled', 'notes' => $data['reason']]);

        app(\App\Services\Billing\RequestChargeService::class)->voidForBillRef(
            $drugRequest->bill_ref,
            'pharmacy',
            'Prescription cancelled: ' . $data['reason']
        );

        try {
            \App\Services\PharmacyAuditService::logPrescriptionCancelled($drugRequest->id, $drugRequest->patient_id, $data['reason']);
        } catch (\Throwable $e) {
            \Log::warning('PharmacyAuditLog failed: ' . $e->getMessage());
        }

        $drugRequest->sendPharmacyNotification(\App\Notifications\PharmacyNotification::CANCELLED);

        return redirect()->back()->with('success', 'Prescription cancelled.');
    }

    public function returnDrug(Request $request, DrugRequest $drugRequest)
    {
        $data = $request->validate(['reason' => 'required|string|max:500']);

        if ($drugRequest->status === 'cancelled') {
            return redirect()->back()->with('error', 'This prescription has already been cancelled.');
        }

        $dispensed = (int) ($drugRequest->fulfilled_quantity ?? 0);
        if ($dispensed <= 0) {
            return redirect()->back()->with('error', 'Nothing has been dispensed for this prescription. Use "Cancel" instead.');
        }

        $returnedBatches = [];

        \DB::transaction(function () use ($drugRequest, $data, $dispensed, &$returnedBatches) {
            $movements = \App\Models\StockMovement::where('drug_request_id', $drugRequest->id)
                ->where('type', 'out')
                ->orderByDesc('id')
                ->get();

            $remaining = $dispensed;

            foreach ($movements as $movement) {
                if ($remaining <= 0) break;

                $qty = min((int) $movement->quantity, $remaining);
                if ($qty <= 0) continue;

                $batch = \App\Models\DrugBatch::whereKey($movement->drug_batch_id)->lockForUpdate()->first();
                if (!$batch) continue;

                $batch->increment('quantity', $qty);

                \App\Models\StockMovement::create([
                    'drug_batch_id'   => $batch->id,
                    'drug_request_id' => $drugRequest->id,
                    'patient_id'      => $drugRequest->patient_id,
                    'type'            => 'in',
                    'quantity'        => $qty,
                    'balance_after'   => $batch->quantity,
                    'user_id'         => auth()->id(),
                    'reference'       => $drugRequest->bill_ref,
                    'notes'           => 'Returned: ' . $data['reason'],
                ]);

                $returnedBatches[] = ['batch_id' => $batch->id, 'quantity' => $qty];
                $remaining -= $qty;
            }

            $drugRequest->update([
                'fulfilled_quantity' => 0,
                'status'             => 'cancelled',
                'notes'              => $data['reason'],
            ]);

            // Reverse the pharmacy billing lines for this prescription
            // (voids unpaid charges, auto-refunds anything already collected)
            app(\App\Services\Billing\RequestChargeService::class)->voidForBillRef(
                $drugRequest->bill_ref,
                'pharmacy',
                'Prescription returned: ' . $data['reason']
            );
        });

        try {
            \App\Services\PharmacyAuditService::log('prescription_returned', 'pharmacy', 'drug_request', $drugRequest->id, 'Prescription returned', [
                'patient_id' => $drugRequest->patient_id,
                'quantity'   => $dispensed,
                'reason'     => $data['reason'],
                'batches'    => $returnedBatches,
            ]);
        } catch (\Throwable $e) {
            \Log::warning('PharmacyAuditLog failed: ' . $e->getMessage());
        }

        $drugRequest->sendPharmacyNotification(\App\Notifications\PharmacyNotification::CANCELLED);

        return redirect()->back()->with('success', 'Medication returned to stock and prescription cancelled.');
    }

    public function destroy(DrugRequest $drugRequest)
    {
        // Deletion is disabled: requests are cancelled so charges can be reversed.
        $data = request()->validate(['reason' => 'nullable|string|max:500']);

        if (in_array($drugRequest->status, ['done', 'cancelled'], true)) {
            return redirect()->back()->with('error', 'This prescription can no longer be cancelled.');
        }

        $dispensed = (int) ($drugRequest->fulfilled_quantity ?? 0);
        if ($dispensed > 0) {
            return redirect()->back()->with('error', 'Medication has already been dispensed. Use "Return Drug" instead.');
        }

        $drugRequest->update(['status' => 'cancelled', 'notes' => $data['reason'] ?? 'Cancelled via delete action']);

        app(\App\Services\Billing\RequestChargeService::class)->voidForBillRef(
            $drugRequest->bill_ref,
            'pharmacy',
            'Prescription cancelled'
        );

        return redirect()->back()->with('success', 'Prescription cancelled and charges reversed.');
    }
}
