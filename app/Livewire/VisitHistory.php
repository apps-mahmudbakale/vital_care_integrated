<?php

namespace App\Livewire;

use App\Models\Billing;
use Livewire\Component;

class VisitHistory extends Component
{
    public $patient;

    protected $listeners = ['refreshVisits' => '$refresh'];

    public function mount(\App\Models\Patient $patient)
    {
        $this->patient = $patient;
    }

    public function render()
    {
        $history = $this->patient->checkIns()
            ->with(['clinic', 'appointmentType', 'specialty', 'appointment'])
            ->latest('check_in_date')
            ->get();

        // Build set of appointment IDs whose consultation bill is paid
        $appointmentIds = $history->pluck('appointment_id')->filter()->toArray();
        $consultPaidIds = [];

        if (!empty($appointmentIds)) {
            $paidBills = Billing::where('service', 'like', 'consultation:%')
                ->where('status', \App\Models\Billing::STATUS_PAID)
                ->get(['bill_ref']);

            foreach ($paidBills as $bill) {
                if (preg_match('/^CONSULT-(\d+)-/', $bill->bill_ref, $m)) {
                    $aid = (int) $m[1];
                    if (in_array($aid, $appointmentIds)) {
                        $consultPaidIds[$aid] = true;
                    }
                }
            }
        }

        return view('livewire.visit-history', [
            'history'        => $history,
            'consultPaidIds' => $consultPaidIds,
        ]);
    }
}
