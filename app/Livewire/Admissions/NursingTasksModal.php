<?php

namespace App\Livewire\Admissions;

use App\Models\Admission;
use App\Models\NursingTask;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class NursingTasksModal extends Component
{
    public Admission $admission;
    public array $tasks = [];
    public bool $isSubmitting = false;

    protected function rules()
    {
        return [
            'tasks' => 'required|array|min:1',
            'tasks.*.task_description' => 'required|string|max:500',
            'tasks.*.due_at' => 'nullable|date_format:Y-m-d\TH:i',
        ];
    }

    public function mount(Admission $admission)
    {
        $this->admission = $admission;
        $this->tasks = [
            [
                'task_description' => '',
                'due_at' => null,
            ]
        ];
    }

    public function addTask()
    {
        $this->tasks[] = [
            'task_description' => '',
            'due_at' => null,
        ];
    }

    public function removeTask($index)
    {
        if (count($this->tasks) > 1) {
            unset($this->tasks[$index]);
            $this->tasks = array_values($this->tasks);
        }
    }

    public function submitTasks()
    {
        $this->isSubmitting = true;

        try {
            $this->validate();

            DB::transaction(function () {
                foreach ($this->tasks as $taskData) {
                    NursingTask::create([
                        'admission_id' => $this->admission->id,
                        'task_description' => $taskData['task_description'],
                        'due_at' => $taskData['due_at'] ?? null,
                        'status' => 'pending',
                    ]);
                }
            });

            $taskCount = count($this->tasks);
            $this->dispatch('notify', [
                'type' => 'success',
                'message' => $taskCount . ' nursing task' . ($taskCount > 1 ? 's' : '') . ' created successfully.'
            ]);
            $this->dispatch('close-modal');
            $this->dispatch('refreshNursingTasks');
        } catch (\Illuminate\Validation\ValidationException $e) {
            // Let Livewire handle validation exceptions
            throw $e;
        } catch (\Exception $e) {
            $this->dispatch('notify', [
                'type' => 'error',
                'message' => 'Failed to create tasks. Please try again.'
            ]);
        } finally {
            $this->isSubmitting = false;
        }
    }

    public function render()
    {
        return view('livewire.admissions.nursing-tasks-modal');
    }
}
