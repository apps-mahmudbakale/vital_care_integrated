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
        $checkIns = $this->patient->checkIns()->with(['clinic', 'appointmentType', 'specialty', 'appointment'])->latest('check_in_date')->get()->map(function($item) {
            $item->type = 'Visit';
            $item->date = $item->check_in_date;
            return $item;
        });

        $appointments = $this->patient->appointments()->with(['clinic', 'appointmentType', 'specialty'])->whereNotIn('status', ['Checked-in'])->get()->map(function($item) {
            $item->type = 'Appointment';
            $item->date = $item->start_at;
            return $item;
        });

        $history = $checkIns->concat($appointments)->sortByDesc('date');

        // Build set of appointment IDs whose consultation bill is paid
        $appointmentIds = $checkIns->pluck('appointment_id')->filter()->toArray();
        $consultPaidIds = [];

        if (!empty($appointmentIds)) {
            $paidBills = Billing::where('service', 'like', 'consultation:%')
                ->where('status', 1)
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
