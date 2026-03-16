<div>
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Procedure Nursing Tasks</h5>
        </div>
        <div class="card-body">
            @if (session()->has('success'))
                <div class="alert alert-success alert-dismissible" role="alert">
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            <form wire:submit.prevent="addTask" class="row g-3 mb-4">
                <div class="col-md-7">
                    <label class="form-label" for="task_description">Task Description</label>
                    <input type="text" id="task_description" class="form-control @error('task_description') is-invalid @enderror" placeholder="e.g., Monitor vitals every 30 mins" wire:model="task_description">
                    @error('task_description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="due_at">Due At (Optional)</label>
                    <input type="datetime-local" id="due_at" class="form-control @error('due_at') is-invalid @enderror" wire:model="due_at">
                    @error('due_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button class="btn btn-primary w-100" type="submit">
                        <i class="ti tabler-plus me-1"></i> Add
                    </button>
                </div>
            </form>

            <hr>

            @if($tasks->count() > 0)
                <div class="table-responsive text-nowrap">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th width="50">Status</th>
                                <th>Task Description</th>
                                <th>Due At</th>
                                <th>Created At</th>
                                <th width="100">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="table-border-bottom-0">
                            @foreach($tasks as $task)
                                <tr class="{{ $task->status == 'completed' ? 'table-light' : '' }}">
                                    <td>
                                        <div class="form-check mb-0">
                                            <input class="form-check-input" type="checkbox" id="task_{{ $task->id }}" wire:click="toggleTask({{ $task->id }})" {{ $task->status == 'completed' ? 'checked' : '' }}>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="{{ $task->status == 'completed' ? 'text-decoration-line-through text-muted' : 'fw-medium' }}">
                                            {{ $task->task_description }}
                                        </span>
                                    </td>
                                    <td>
                                        @if($task->due_at)
                                            <span class="badge bg-label-secondary">{{ $task->due_at->format('d M, H:i') }}</span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td><small>{{ $task->created_at->format('d M, H:i') }}</small></td>
                                    <td>
                                        <button class="btn btn-sm btn-icon btn-text-danger rounded-pill" wire:click="deleteTask({{ $task->id }})" title="Delete Task" onclick="return confirm('Delete this task?')">
                                            <i class="ti tabler-trash icon-sm"></i>
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="text-center text-muted my-4">
                    <i class="ti tabler-list-check icon-xl mb-2"></i>
                    <p>No nursing tasks assigned for this procedure.</p>
                </div>
            @endif
        </div>
    </div>
</div>
