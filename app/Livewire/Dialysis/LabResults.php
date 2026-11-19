<?php

namespace App\Livewire\Dialysis;

use App\Livewire\Dialysis\Concerns\ManagesSessionRows;
use App\Models\DialysisLabResult;
use App\Models\DialysisSession;
use App\Models\LabTest;
use Illuminate\Validation\Rule;
use Livewire\Component;

class LabResults extends Component
{
    use ManagesSessionRows;

    public DialysisSession $dialysisSession;

    public function mount(DialysisSession $dialysisSession)
    {
        $this->dialysisSession = $dialysisSession;

        $this->rows = $dialysisSession->labResults()
            ->get()
            ->map(fn (DialysisLabResult $result) => [
                'id' => $result->id,
                'type' => $result->type,
                'lab_test_id' => $result->lab_test_id,
                'value' => $result->value ?? '',
            ])
            ->all();

        if ($this->rows === []) {
            $this->addRow();
        }
    }

    protected function emptyRow(): array
    {
        return ['id' => null, 'type' => 'pre', 'lab_test_id' => '', 'value' => ''];
    }

    public function save(): void
    {
        $this->authorize('update-dialysis');

        $this->validate([
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.type' => ['required', Rule::in(['pre', 'post'])],
            'rows.*.lab_test_id' => ['required', 'exists:lab_tests,id'],
            'rows.*.value' => ['nullable', 'string', 'max:255'],
        ]);

        $keptIds = [];

        foreach ($this->rows as $row) {
            $record = !empty($row['id'])
                ? $this->dialysisSession->labResults()->find($row['id'])
                : null;

            $record ??= new DialysisLabResult();

            $record->fill([
                'dialysis_session_id' => $this->dialysisSession->id,
                'branch_id' => $this->dialysisSession->branch_id,
                'user_id' => auth()->id(),
                'type' => $row['type'],
                'lab_test_id' => $row['lab_test_id'],
                'value' => $row['value'] !== '' ? $row['value'] : null,
            ])->save();

            $keptIds[] = $record->id;
        }

        $this->dialysisSession->labResults()
            ->whereNotIn('id', $keptIds)
            ->delete();

        $this->dispatch('notify', ['type' => 'success', 'message' => 'Lab results saved.']);
    }

    public function render()
    {
        $labTests = LabTest::orderBy('name')->get();

        return view('livewire.dialysis.lab-results', compact('labTests'));
    }
}
