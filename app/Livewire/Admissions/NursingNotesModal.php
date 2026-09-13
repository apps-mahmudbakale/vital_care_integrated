<?php

namespace App\Livewire\Admissions;

use App\Models\Admission;
use App\Models\NursingNote;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class NursingNotesModal extends Component
{
    public Admission $admission;
    public string $note = '';
    public bool $isSubmitting = false;

    protected function rules()
    {
        return [
            'note' => 'required|string|max:10000',
        ];
    }

    public function mount(Admission $admission)
    {
        $this->admission = $admission;
    }

    public function submitNote()
    {
        $this->isSubmitting = true;

        try {
            $this->validate();

            DB::transaction(function () {
                NursingNote::create([
                    'admission_id' => $this->admission->id,
                    'user_id' => auth()->id(),
                    'note' => $this->note,
                ]);
            });

            $this->dispatch('notify', [
                'type' => 'success',
                'message' => 'Nursing note created successfully.'
            ]);
            $this->dispatch('close-modal');
            $this->dispatch('refreshNursingNotes');
        } catch (\Illuminate\Validation\ValidationException $e) {
            // Let Livewire handle validation exceptions
            throw $e;
        } catch (\Exception $e) {
            $this->dispatch('notify', [
                'type' => 'error',
                'message' => 'Failed to create nursing note. Please try again.'
            ]);
        } finally {
            $this->isSubmitting = false;
        }
    }

    public function render()
    {
        return view('livewire.admissions.nursing-notes-modal');
    }
}
