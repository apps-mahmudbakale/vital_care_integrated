<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">Nursing Tasks</h5>
        @can('update-dialysis')
        <span class="badge bg-label-warning">
            {{ $tasks->where('status', \App\Models\DialysisTask::STATUS_PENDING)->count() }} open
        </span>
        @endcan
    </div>
    <div class="card-body">
        @can('update-dialysis')
        <div class="row g-2 mb-4">
            <div class="col-md-7">
                <input type="text" wire:model="description" class="form-control @error('description') is-invalid @enderror"
                    placeholder="Task description..." wire:keydown.enter="addTask">
                @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-3">
                <input type="datetime-local" wire:model="dueAt" class="form-control @error('dueAt') is-invalid @enderror">
                @error('dueAt') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-2">
                <button class="btn btn-primary w-100" wire:click="addTask">
                    <i class="ti tabler-plus me-1"></i> Add
                </button>
            </div>
        </div>
        @endcan

        <div class="table-responsive">
            <table class="table table-sm mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Task</th><th>Due</th><th>Status</th>
                        @can('update-dialysis')<th style="width: 110px;"></th>@endcan
                    </tr>
                </thead>
                <tbody>
                    @forelse($tasks as $task)
                    <tr>
                        <td class="{{ $task->status === \App\Models\DialysisTask::STATUS_COMPLETED ? 'text-muted' : '' }}">
                            {{ $task->description }}
                        </td>
                        <td>{{ $task->due_at?->format('d M Y H:i') ?? '—' }}</td>
                        <td>
                            @if($task->status === \App\Models\DialysisTask::STATUS_COMPLETED)
                            <span class="badge bg-label-success">Completed</span>
                            <small class="text-muted d-block">{{ $task->processedBy?->name ?? 'System' }} · {{ $task->processed_at?->format('d M Y H:i') }}</small>
                            @elseif($task->status === \App\Models\DialysisTask::STATUS_CANCELLED)
                            <span class="badge bg-label-secondary">Cancelled</span>
                            @else
                            <span class="badge bg-label-warning">Pending</span>
                            @endif
                        </td>
                        @can('update-dialysis')
                        <td>
                            @if(in_array($task->status, [\App\Models\DialysisTask::STATUS_PENDING, \App\Models\DialysisTask::STATUS_COMPLETED], true))
                            <button type="button" class="btn btn-sm btn-icon btn-label-success" wire:click="toggleTask({{ $task->id }})"
                                title="{{ $task->status === \App\Models\DialysisTask::STATUS_PENDING ? 'Mark complete' : 'Reopen' }}">
                                <i class="ti {{ $task->status === \App\Models\DialysisTask::STATUS_PENDING ? 'tabler-check' : 'tabler-rotate' }}"></i>
                            </button>
                            @endif
                            <button type="button" class="btn btn-sm btn-icon btn-label-danger" wire:click="deleteTask({{ $task->id }})"
                                wire:confirm="Delete this task?" title="Delete">
                                <i class="ti tabler-trash"></i>
                            </button>
                        </td>
                        @endcan
                    </tr>
                    @empty
                    <tr><td colspan="4" class="text-center text-muted py-4">No nursing tasks recorded.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
