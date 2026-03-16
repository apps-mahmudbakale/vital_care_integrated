<?php

namespace App\Livewire\Procedures;

use App\Models\ProcedureOrder;
use App\Models\NursingTask;
use Livewire\Component;

class NursingTasks extends Component
{
    public ProcedureOrder $procedureOrder;
    public $task_description;
    public $due_at;

    protected $rules = [
        'task_description' => 'required|string',
        'due_at' => 'nullable|date',
    ];

    public function mount(ProcedureOrder $procedureOrder)
    {
        $this->procedureOrder = $procedureOrder;
    }

    public function addTask()
    {
        $this->validate();

        NursingTask::create([
            'procedure_order_id' => $this->procedureOrder->id,
            'task_description' => $this->task_description,
            'due_at' => $this->due_at,
            'status' => 'pending',
        ]);

        $this->reset(['task_description', 'due_at']);
        $this->procedureOrder->load('nursingTasks');
        session()->flash('success', 'Task added successfully.');
    }

    public function toggleTask($taskId)
    {
        $task = NursingTask::where('procedure_order_id', $this->procedureOrder->id)->findOrFail($taskId);
        $task->status = $task->status === 'completed' ? 'pending' : 'completed';
        $task->save();
        $this->procedureOrder->load('nursingTasks');
    }

    public function deleteTask($taskId)
    {
        NursingTask::where('procedure_order_id', $this->procedureOrder->id)->findOrFail($taskId)->delete();
        $this->procedureOrder->load('nursingTasks');
        session()->flash('success', 'Task deleted successfully.');
    }

    public function render()
    {
        $tasks = $this->procedureOrder->nursingTasks()->latest()->get();
        return view('livewire.procedures.nursing-tasks', compact('tasks'));
    }
}
