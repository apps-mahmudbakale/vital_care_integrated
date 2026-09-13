<?php

namespace App\Livewire\Admissions;

use App\Models\Admission;
use App\Models\ProgressReport;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class ProgressReportModal extends Component
{
    public Admission $admission;
    public string $note = '';
    public string $treatment_plan = '';
    public bool $isSubmitting = false;

    protected function rules()
    {
        return [
            'note' => 'required|string|min:10|max:5000',
            'treatment_plan' => 'nullable|string|max:5000',
        ];
    }

    protected $messages = [
        'note.required' => 'Progress note is required.',
        'note.min' => 'Progress note must be at least 10 characters.',
        'note.max' => 'Progress note cannot exceed 5000 characters.',
        'treatment_plan.max' => 'Treatment plan cannot exceed 5000 characters.',
    ];

    public function mount(Admission $admission)
    {
        $this->admission = $admission;
        $this->note = '';
        $this->treatment_plan = '';
    }

    public function submitReport()
    {
        $this->isSubmitting = true;

        try {
            $this->validate();

            DB::transaction(function () {
                ProgressReport::create([
                    'admission_id' => $this->admission->id,
                    'user_id' => auth()->id(),
                    'note' => $this->note,
                    'treatment_plan' => $this->treatment_plan,
                ]);
            });

            $this->dispatch('notify', [
                'type' => 'success',
                'message' => 'Progress report created successfully.'
            ]);
            $this->dispatch('close-modal');
            $this->dispatch('refreshProgressReports');
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            $this->dispatch('notify', [
                'type' => 'error',
                'message' => 'Failed to create progress report. Please try again.'
            ]);
        } finally {
            $this->isSubmitting = false;
        }
    }

    public function render()
    {
        return view('livewire.admissions.progress-report-modal');
    }
}

