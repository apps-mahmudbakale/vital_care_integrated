<?php

namespace App\Livewire\Dialysis;

use App\Models\DialysisSession;
use App\Models\DialysisTask;
use Livewire\Component;

class NursingTasks extends Component
{
    public DialysisSession $dialysisSession;

    public string $description = '';
    public ?string $dueAt = '';

    public function mount(DialysisSession $dialysisSession)
    {
        $this->dialysisSession = $dialysisSession;
    }

    public function addTask(): void
    {
        $this->authorize('update-dialysis');

        if ($this->dueAt === '') {
            $this->dueAt = null;
        }

        $this->validate([
            'description' => ['required', 'string'],
            'dueAt' => ['nullable', 'date'],
        ]);

        $this->dialysisSession->tasks()->create([
            'branch_id' => $this->dialysisSession->branch_id,
            'user_id' => auth()->id(),
            'description' => $this->description,
            'due_at' => $this->dueAt !== '' ? $this->dueAt : null,
            'status' => DialysisTask::STATUS_PENDING,
        ]);

        $this->reset(['description', 'dueAt']);
        $this->dispatch('notify', ['type' => 'success', 'message' => 'Nursing task added.']);
    }

    public function toggleTask(int $taskId): void
    {
        $this->authorize('update-dialysis');

        $task = $this->dialysisSession->tasks()->findOrFail($taskId);

        if ($task->status === DialysisTask::STATUS_PENDING) {
            $task->status = DialysisTask::STATUS_COMPLETED;
            $task->processed_by_id = auth()->id();
            $task->processed_at = now();
        } else {
            $task->status = DialysisTask::STATUS_PENDING;
            $task->processed_by_id = null;
            $task->processed_at = null;
        }

        $task->save();
    }

    public function deleteTask(int $taskId): void
    {
        $this->authorize('update-dialysis');

        $this->dialysisSession->tasks()->findOrFail($taskId)->delete();
    }

    public function render()
    {
        return view('livewire.dialysis.nursing-tasks', [
            'tasks' => $this->dialysisSession->tasks()
                ->with('processedBy')
                ->orderByRaw('status = ? desc', [DialysisTask::STATUS_PENDING])
                ->orderBy('due_at')
                ->get(),
        ]);
    }
}
