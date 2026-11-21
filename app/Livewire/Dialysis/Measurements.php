<?php

namespace App\Livewire\Dialysis;

use App\Livewire\Dialysis\Concerns\ManagesSessionRows;
use App\Models\DialysisMeasurement;
use App\Models\DialysisSession;
use App\Models\VitalReference;
use Livewire\Component;

class Measurements extends Component
{
    use ManagesSessionRows;

    public DialysisSession $dialysisSession;

    public function mount(DialysisSession $dialysisSession)
    {
        $this->dialysisSession = $dialysisSession;

        $this->rows = $dialysisSession->measurements()
            ->get()
            ->map(fn (DialysisMeasurement $measurement) => [
                'id' => $measurement->id,
                'vital_reference_id' => $measurement->vital_reference_id,
                'value' => $measurement->value ?? '',
                'comment' => $measurement->comment ?? '',
            ])
            ->all();

        if ($this->rows === []) {
            $this->addRow();
        }
    }

    protected function emptyRow(): array
    {
        return ['id' => null, 'vital_reference_id' => '', 'value' => '', 'comment' => ''];
    }

    public function save(): void
    {
        $this->authorize('update-dialysis');

        $this->validate([
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.vital_reference_id' => ['required', 'exists:vital_references,id'],
            'rows.*.value' => ['nullable', 'string', 'max:255'],
            'rows.*.comment' => ['nullable', 'string', 'max:255'],
        ]);

        $keptIds = [];

        foreach ($this->rows as $row) {
            $record = !empty($row['id'])
                ? $this->dialysisSession->measurements()->find($row['id'])
                : null;

            $record ??= new DialysisMeasurement();

            $record->fill([
                'dialysis_session_id' => $this->dialysisSession->id,
                'branch_id' => $this->dialysisSession->branch_id,
                'user_id' => auth()->id(),
                'vital_reference_id' => $row['vital_reference_id'],
                'value' => $row['value'] !== '' ? $row['value'] : null,
                'comment' => $row['comment'] !== '' ? $row['comment'] : null,
            ])->save();

            $keptIds[] = $record->id;
        }

        $this->dialysisSession->measurements()
            ->whereNotIn('id', $keptIds)
            ->delete();

        $this->dispatch('notify', ['type' => 'success', 'message' => 'Measurements saved.']);
    }

    public function render()
    {
        $vitals = VitalReference::orderBy('name')->get();

        return view('livewire.dialysis.measurements', compact('vitals'));
    }
}
