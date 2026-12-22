<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ProcedureOrder;
use App\Models\Patient;
use App\Models\Procedure;
use App\Models\Billing;

class ProcedureOrderController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->get('status', 'pending');
        $search = $request->get('search', '');
        $procedure_id = $request->get('procedure_id', '');

        $query = ProcedureOrder::with(['patient.user', 'procedure', 'user'])
            ->where('status', $status);

        if ($search) {
            $query->whereHas('patient.user', function($q) use ($search) {
                $q->where('firstname', 'like', "%{$search}%")
                  ->orWhere('lastname', 'like', "%{$search}%");
            })->orWhereHas('patient', function($q) use ($search) {
                $q->where('hospital_no', 'like', "%{$search}%");
            });
        }

        if ($procedure_id) {
            $query->where('procedure_id', $procedure_id);
        }

        $procedureOrders = $query->latest()->paginate(20);
        $procedures = Procedure::all();

        return view('procedure-orders.index', compact('procedureOrders', 'status', 'search', 'procedure_id', 'procedures'));
    }

    public function create(Patient $patient)
    {
        $procedures = Procedure::all();
        return view('procedure-orders.create', compact('patient', 'procedures'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'procedure_id' => 'required|exists:procedures,id',
            'notes' => 'nullable|string',
        ]);

        $patient = Patient::findOrFail($validated['patient_id']);
        $latestCheckIn = $patient->checkIns()->latest()->first();

        $procedureOrder = ProcedureOrder::create([
            'patient_id' => $validated['patient_id'],
            'check_in_id' => $latestCheckIn ? $latestCheckIn->id : null,
            'procedure_id' => $validated['procedure_id'],
            'notes' => $validated['notes'] ?? null,
            'user_id' => auth()->id(),
            'status' => 'pending',
        ]);

        try {
            app(\App\Services\Billing\BillingService::class)->createCharge(
                $procedureOrder->procedure,
                'procedure',
                'PROC-' . $procedureOrder->id,
                $patient
            );
        } catch (\Throwable $e) {
            \Log::warning('Procedure billing failed: ' . $e->getMessage());
        }

        app(\App\Services\QueueService::class)
            ->queueServiceRequest($procedureOrder, 'procedure', 'id', auth()->user());

        return redirect()->route('app.procedure-orders.show', $procedureOrder->id)
            ->with('success', 'Procedure request created successfully.');
    }

    public function show(ProcedureOrder $procedureOrder)
    {
        $procedureOrder->load([
            'patient.user', 
            'procedure.category', 
            'user', 
            'checklistItems.checkedByUser', 
            'procedureNotes.user', 
            'nursingTasks', 
            'consumableRequests.consumable', 
            'consumableRequests.user', 
            'consumableRequests.store', 
            'consents'
        ]);
        
        $patient = $procedureOrder->patient;
        $patient->load(['vitals' => function($query) {
            $query->latest();
        }]);

        $outstanding_balance = $patient->payableBalance();
        $wallet_balance = $patient->wallet ? $patient->wallet->balance : 0;

        return view('procedure-orders.show', compact('procedureOrder', 'patient', 'outstanding_balance', 'wallet_balance'));
    }
    public function update(Request $request, ProcedureOrder $procedureOrder)
    {
        $validated = $request->validate([
            'status' => 'required|in:pending,in_progress,completed,cancelled',
        ]);

        $updateData = ['status' => $validated['status']];

        if ($validated['status'] === 'in_progress' && !$procedureOrder->start_time) {
            $updateData['start_time'] = now();
        }

        if ($validated['status'] === 'completed' && !$procedureOrder->end_time) {
            $updateData['end_time'] = now();
        }

        $procedureOrder->update($updateData);

        if ($validated['status'] === 'cancelled') {
            app(\App\Services\Billing\RequestChargeService::class)->voidForBillRef(
                'PROC-' . $procedureOrder->id,
                'procedure',
                'Procedure order cancelled'
            );
        }

        if (in_array($validated['status'], ['completed', 'cancelled'], true)) {
            if ($procedureOrder->queue_entry_id) {
                \App\Models\QueueEntry::whereKey($procedureOrder->queue_entry_id)
                    ->whereNotIn('status', ['completed', 'cancelled'])
                    ->update(['status' => $validated['status'], 'completion_time' => now()]);
            }

            app(\App\Services\QueueService::class)
                ->closeServiceLines('procedure', (string) $procedureOrder->id);
        }

        return redirect()->back()->with('success', 'Procedure status updated to ' . ucfirst(str_replace('_', ' ', $validated['status'])));
    }
}
