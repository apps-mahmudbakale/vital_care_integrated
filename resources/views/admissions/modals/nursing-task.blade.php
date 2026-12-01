<div class="modal-header">
    <div>
        <h5 class="modal-title mb-0">Add Nursing Tasks</h5>
        <small class="text-muted">
            {{ $admission->patient->user->FullName() }}
            · {{ $admission->admission_no }}
        </small>
    </div>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<form method="POST"
      action="{{ route('app.admissions.nursing-tasks.store', $admission) }}"
      data-modal-form
      data-reload="1">
    @csrf
    <div class="modal-body">
        <p class="text-muted small mb-3">
            Add one task per row. Rows without a description are ignored.
        </p>

        <div id="nursing-task-rows">
            <div class="row g-3 nursing-task-row align-items-end mb-3">
                <div class="col-md-8">
                    <label class="form-label">Task Description</label>
                    <input type="text"
                           name="tasks[0][task_description]"
                           class="form-control"
                           placeholder="e.g. Administer Paracetamol 500mg">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Due At (Optional)</label>
                    <input type="datetime-local" name="tasks[0][due_at]" class="form-control">
                </div>
                <div class="col-md-1 d-flex align-items-end">
                    <button type="button"
                            class="btn btn-icon btn-label-danger"
                            data-remove-nursing-task
                            title="Remove row"
                            aria-label="Remove row"
                            style="display: none;">
                        <i class="ti tabler-trash"></i>
                    </button>
                </div>
            </div>
        </div>

        <button type="button" class="btn btn-sm btn-label-primary" id="add-nursing-task-row">
            <i class="ti tabler-plus me-1"></i> Add another task
        </button>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary" data-loading-text="Saving...">
            <i class="ti tabler-check me-1"></i> Save Tasks
        </button>
    </div>
</form>

<script>
    (function () {
        const rows = document.getElementById('nursing-task-rows');
        const addButton = document.getElementById('add-nursing-task-row');

        if (!rows || !addButton) return;

        let nextIndex = 1;

        function buildRow(index) {
            const row = document.createElement('div');
            row.className = 'row g-3 nursing-task-row align-items-end mb-3';
            row.innerHTML = `
                <div class="col-md-8">
                    <label class="form-label">Task Description</label>
                    <input type="text"
                           name="tasks[${index}][task_description]"
                           class="form-control"
                           placeholder="e.g. Administer Paracetamol 500mg">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Due At (Optional)</label>
                    <input type="datetime-local" name="tasks[${index}][due_at]" class="form-control">
                </div>
                <div class="col-md-1 d-flex align-items-end">
                    <button type="button"
                            class="btn btn-icon btn-label-danger"
                            data-remove-nursing-task
                            title="Remove row"
                            aria-label="Remove row">
                        <i class="ti tabler-trash"></i>
                    </button>
                </div>
            `;
            return row;
        }

        function syncRemoveButtons() {
            const canRemove = rows.querySelectorAll('.nursing-task-row').length > 1;

            rows.querySelectorAll('[data-remove-nursing-task]').forEach(function (button) {
                button.style.display = canRemove ? '' : 'none';
            });
        }

        addButton.addEventListener('click', function () {
            rows.appendChild(buildRow(nextIndex++));
            syncRemoveButtons();
        });

        rows.addEventListener('click', function (event) {
            const button = event.target.closest('[data-remove-nursing-task]');
            if (!button) return;

            button.closest('.nursing-task-row').remove();
            syncRemoveButtons();
        });

        syncRemoveButtons();
    })();
</script>
