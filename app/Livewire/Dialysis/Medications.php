<?php

namespace App\Livewire\Dialysis;

use App\Livewire\Dialysis\Concerns\ManagesSessionRows;
use App\Models\DialysisMedication;
use App\Models\DialysisSession;
use App\Models\Drug;
use App\Models\DrugGeneric;
use Livewire\Component;

class Medications extends Component
{
    use ManagesSessionRows;

    public DialysisSession $dialysisSession;

    public function mount(DialysisSession $dialysisSession)
    {
        $this->dialysisSession = $dialysisSession;

        $this->rows = $dialysisSession->medications()
            ->get()
            ->map(fn (DialysisMedication $medication) => [
                'id' => $medication->id,
                'drug_id' => $medication->drug_id ?? '',
                'generic_id' => $medication->generic_id ?? '',
                'administered_at' => $medication->administered_at?->format('Y-m-d\TH:i') ?? '',
                'dosage' => $medication->dosage ?? '',
            ])
            ->all();

        if ($this->rows === []) {
            $this->addRow();
        }
    }

    protected function emptyRow(): array
    {
        return [
            'id' => null,
            'drug_id' => '',
            'generic_id' => '',
            'administered_at' => '',
            'dosage' => '',
        ];
    }

    public function save(): void
    {
        $this->authorize('update-dialysis');

        $this->validate([
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.drug_id' => ['nullable', 'required_without:rows.*.generic_id', 'exists:drugs,id'],
            'rows.*.generic_id' => ['nullable', 'required_without:rows.*.drug_id', 'exists:drug_generics,id'],
            'rows.*.administered_at' => ['nullable', 'date'],
            'rows.*.dosage' => ['nullable', 'string', 'max:255'],
        ], [
            'rows.*.drug_id.required_without' => 'Select a drug or a generic name.',
            'rows.*.generic_id.required_without' => 'Select a drug or a generic name.',
        ]);

        $keptIds = [];

        foreach ($this->rows as $row) {
            $record = !empty($row['id'])
                ? $this->dialysisSession->medications()->find($row['id'])
                : null;

            $record ??= new DialysisMedication();

            $record->fill([
                'dialysis_session_id' => $this->dialysisSession->id,
                'branch_id' => $this->dialysisSession->branch_id,
                'user_id' => auth()->id(),
                'drug_id' => $row['drug_id'] !== '' ? $row['drug_id'] : null,
                'generic_id' => $row['generic_id'] !== '' ? $row['generic_id'] : null,
                'administered_at' => $row['administered_at'] !== '' ? $row['administered_at'] : null,
                'dosage' => $row['dosage'] !== '' ? $row['dosage'] : null,
            ])->save();

            $keptIds[] = $record->id;
        }

        $this->dialysisSession->medications()
            ->whereNotIn('id', $keptIds)
            ->delete();

        $this->dispatch('notify', ['type' => 'success', 'message' => 'Medications saved.']);
    }

    public function render()
    {
        return view('livewire.dialysis.medications', [
            'drugs' => Drug::orderBy('name')->get(),
            'generics' => DrugGeneric::orderBy('name')->get(),
        ]);
    }
}
