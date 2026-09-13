<?php

namespace App\Livewire\Admissions;

use App\Models\Admission;
use App\Models\NursingTask;
use Livewire\Component;

class NursingTasks extends Component
{
    public Admission $admission;
    public $task_description;
    public $due_at;

    protected $rules = [
        'task_description' => 'required|string',
        'due_at' => 'nullable|date',
    ];

    protected $listeners = [
        'refreshNursingTasks' => 'refreshTasks',
    ];

    public function addTask()
    {
        $this->validate();

        NursingTask::create([
            'admission_id' => $this->admission->id,
            'task_description' => $this->task_description,
            'due_at' => $this->due_at,
            'status' => 'pending',
        ]);

        $this->reset(['task_description', 'due_at']);
        $this->admission->load('nursingTasks');
        session()->flash('success', 'Task added successfully.');
    }

    public function toggleTask($taskId)
    {
        $task = NursingTask::find($taskId);
        $task->status = $task->status === 'completed' ? 'pending' : 'completed';
        $task->save();
        $this->admission->load('nursingTasks');
    }

    public function deleteTask($taskId)
    {
        NursingTask::find($taskId)->delete();
        $this->admission->load('nursingTasks');
    }

    public function refreshTasks()
    {
        $this->admission->load('nursingTasks');
    }

    public function render()
    {
        return view('livewire.admissions.nursing-tasks');
    }
}
