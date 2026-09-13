<div>
    <form wire:submit.prevent="submitTasks" novalidate>
        <div class="modal-header">
            <h5 class="modal-title" id="nursingTasksModalTitle">Create Nursing Tasks</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>

        <div class="modal-body">
            <!-- Dynamic rows container -->
            <fieldset>
                <legend class="visually-hidden">Nursing Tasks</legend>
                @foreach($tasks as $index => $task)
                    <div class="row g-3 mb-3 align-items-end">
                        <!-- Task Description Column -->
                        <div class="col-md-7">
                            <label for="task_description_{{ $index }}" class="form-label">
                                Task Description <span class="text-danger" aria-label="required">*</span>
                            </label>
                            <input type="text" 
                                   id="task_description_{{ $index }}"
                                   wire:model="tasks.{{ $index }}.task_description"
                                   class="form-control @error("tasks.$index.task_description") is-invalid @enderror"
                                   placeholder="e.g., Administer Paracetamol 500mg"
                                   maxlength="500"
                                   aria-describedby="error_task_description_{{ $index }}">
                            @error("tasks.$index.task_description")
                                <div id="error_task_description_{{ $index }}" class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>
                        
                        <!-- Due At Column -->
                        <div class="col-md-4">
                            <label for="due_at_{{ $index }}" class="form-label">Due At (Optional)</label>
                            <input type="datetime-local"
                                   id="due_at_{{ $index }}"
                                   wire:model="tasks.{{ $index }}.due_at"
                                   class="form-control @error("tasks.$index.due_at") is-invalid @enderror"
                                   aria-describedby="error_due_at_{{ $index }}">
                            @error("tasks.$index.due_at")
                                <div id="error_due_at_{{ $index }}" class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>
                        
                        <!-- Delete Button Column -->
                        <div class="col-md-1">
                            @if(count($tasks) > 1)
                                <button type="button" 
                                        class="btn btn-danger btn-icon"
                                        wire:click="removeTask({{ $index }})"
                                        aria-label="Delete task row {{ $index + 1 }}"
                                        title="Delete this task row">
                                    <i class="ti tabler-trash"></i>
                                </button>
                            @else
                                <div class="btn btn-danger btn-icon disabled" aria-disabled="true" title="Cannot delete the last task row">
                                    <i class="ti tabler-trash"></i>
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </fieldset>
            
            <!-- Warning message when only 1 row remains -->
            @if(count($tasks) === 1)
                <div class="alert alert-warning alert-dismissible fade show mb-3" role="alert">
                    <i class="ti tabler-alert-circle me-2"></i>
                    <strong>At least one task row is required.</strong> You cannot delete the last remaining row.
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif
            
            <!-- Add Another Task Button -->
            <div class="mb-3">
                <button type="button" 
                        class="btn btn-label-primary btn-sm"
                        wire:click="addTask"
                        aria-label="Add another task row">
                    <i class="ti tabler-plus me-1"></i> Add Another Task
                </button>
            </div>
        </div>

        <div class="modal-footer">
            <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:loading.class="opacity-50">
                <span wire:loading.remove>Create Tasks</span>
                <span wire:loading>
                    <span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>
                    Creating...
                </span>
            </button>
        </div>
    </form>
</div>
