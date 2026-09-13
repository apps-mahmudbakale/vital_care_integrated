<div>
    <div class="card">
        <div class="card-header flex-column flex-md-row d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">Nursing Tasks</h5>
            <div class="d-flex gap-2">
                <button class="btn btn-primary"
                        data-bs-toggle="modal"
                        data-bs-target="#global-modal"
                        data-url="{{ route('app.admissions.nursing-tasks-modal', $admission->id) }}">
                    <i class="ti tabler-list-check me-1"></i> Add Tasks
                </button>
            </div>
        </div>

        <div class="card-body">
            @if (session()->has('success'))
                <div class="alert alert-success alert-dismissible" role="alert">
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            <div class="collapse mb-4" id="addTaskForm" wire:ignore.self>
                <div class="p-4 border rounded">
                    <form wire:submit.prevent="addTask">
                        <div class="row g-3">
                            <div class="col-md-8">
                                <label class="form-label">Task Description</label>
                                <input type="text" wire:model="task_description" class="form-control" placeholder="e.g. Administer Paracetamol 500mg">
                                @error('task_description') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Due At (Optional)</label>
                                <input type="datetime-local" wire:model="due_at" class="form-control">
                                @error('due_at') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-md-1 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary w-100">Add</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th width="50">#</th>
                            <th>Task</th>
                            <th>Due</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($admission->nursingTasks as $task)
                        <tr class="{{ $task->status === 'completed' ? 'table-light' : '' }}">
                            <td>
                                <input type="checkbox" class="form-check-input"
                                    wire:click="toggleTask({{ $task->id }})"
                                    {{ $task->status === 'completed' ? 'checked' : '' }}>
                            </td>
                            <td>
                                <span class="{{ $task->status === 'completed' ? 'text-decoration-line-through text-muted' : '' }}">
                                    {{ $task->task_description }}
                                </span>
                            </td>
                            <td>{{ $task->due_at ? $task->due_at->format('d M H:i') : 'N/A' }}</td>
                            <td>
                                <span class="badge bg-label-{{ $task->status === 'completed' ? 'success' : 'warning' }}">
                                    {{ ucfirst($task->status) }}
                                </span>
                            </td>
                            <td>
                                <button class="btn btn-sm btn-icon text-danger" wire:click="deleteTask({{ $task->id }})" onclick="return confirm('Delete this task?')">
                                    <i class="ti tabler-trash"></i>
                                </button>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="text-center py-5">No tasks assigned for this admission.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
