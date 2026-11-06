<?php

namespace App\Livewire\Admissions;

use App\Models\Admission;
use App\Models\ProgressReport;
use Livewire\Component;

class ProgressReports extends Component
{
    public Admission $admission;
    public $report;

    protected $rules = [
        'report' => 'required|string',
    ];

    public function addReport()
    {
        $this->validate();

        ProgressReport::create([
            'admission_id' => $this->admission->id,
            'user_id' => auth()->id(),
            'report' => $this->report,
        ]);

        $this->report = '';
        $this->admission->load('progressReports.user');
        $this->dispatch('notify', ['type' => 'success', 'message' => 'Progress report saved.']);
    }

    public function deleteReport($reportId)
    {
        $report = ProgressReport::find($reportId);
        if ($report->user_id === auth()->id() || auth()->user()->hasRole('Admin')) {
            $report->delete();
            $this->admission->load('progressReports.user');
        }
    }

    public function render()
    {
        return view('livewire.admissions.progress-reports');
    }
}
