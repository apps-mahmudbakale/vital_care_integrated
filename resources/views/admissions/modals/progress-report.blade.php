<div class="modal-header">
    <div>
        <h5 class="modal-title mb-0">Add Progress Reports</h5>
        <small class="text-muted">
            {{ $admission->patient->user->FullName() }}
            · {{ $admission->admission_no }}
        </small>
    </div>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<form method="POST"
      action="{{ route('app.admissions.progress-reports.store', $admission) }}"
      data-modal-form
      data-reload="1">
    @csrf
    <div class="modal-body">
        <p class="text-muted small mb-3">
            Add one update per editor. Empty editors are ignored.
        </p>

        <div id="progress-report-rows">
            <div class="progress-report-row mb-4" data-report-row>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <label class="form-label mb-0">Progress Update</label>
                    <button type="button"
                            class="btn btn-icon btn-label-danger"
                            data-remove-report-row
                            title="Remove report"
                            aria-label="Remove report"
                            style="display: none;">
                        <i class="ti tabler-trash"></i>
                    </button>
                </div>
                <input type="hidden" name="reports[0][report]" class="js-report-hidden" value="">
                <div class="js-report-editor"
                     data-placeholder="Detail the patient's progress..."
                     data-height="180"></div>
            </div>
        </div>

        <button type="button" class="btn btn-sm btn-label-primary" id="add-progress-report-row">
            <i class="ti tabler-plus me-1"></i> Add another update
        </button>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary" data-loading-text="Saving...">
            <i class="ti tabler-check me-1"></i> Save Reports
        </button>
    </div>
</form>

<script>
    (function () {
        const rows = document.getElementById('progress-report-rows');
        const addButton = document.getElementById('add-progress-report-row');
        if (!rows || !addButton) return;

        let nextIndex = 1;

        function initEditor(row) {
            const $editor = $(row).find('.js-report-editor');
            const $hidden = $(row).find('.js-report-hidden');

            if (!$editor.length || $editor.data('sn-ready')) return;
            $editor.data('sn-ready', true);

            $editor.summernote({
                placeholder: $editor.data('placeholder') || 'Type here...',
                tabsize: 2,
                height: parseInt($editor.data('height'), 10) || 180,
                toolbar: [
                    ['style', ['style']],
                    ['font', ['bold', 'underline', 'italic', 'clear']],
                    ['para', ['ul', 'ol', 'paragraph']],
                    ['table', ['table']],
                    ['insert', ['link']],
                    ['view', ['fullscreen', 'codeview']],
                ],
                callbacks: {
                    onChange: function (contents) {
                        $hidden.val(contents);
                    }
                }
            });

            const initial = $hidden.val();
            if (initial) $editor.summernote('code', initial);
        }

        function syncAllEditors() {
            rows.querySelectorAll('[data-report-row]').forEach(function (row) {
                const $editor = $(row).find('.js-report-editor');
                const $hidden = $(row).find('.js-report-hidden');

                if ($editor.data('sn-ready')) {
                    $hidden.val($editor.summernote('code'));
                }
            });
        }

        function syncRemoveButtons() {
            const canRemove = rows.querySelectorAll('[data-report-row]').length > 1;

            rows.querySelectorAll('[data-remove-report-row]').forEach(function (button) {
                button.style.display = canRemove ? '' : 'none';
            });
        }

        function buildRow(index) {
            const row = document.createElement('div');
            row.className = 'progress-report-row mb-4';
            row.setAttribute('data-report-row', '');
            row.innerHTML = `
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <label class="form-label mb-0">Progress Update</label>
                    <button type="button"
                            class="btn btn-icon btn-label-danger"
                            data-remove-report-row
                            title="Remove report"
                            aria-label="Remove report">
                        <i class="ti tabler-trash"></i>
                    </button>
                </div>
                <input type="hidden" name="reports[${index}][report]" class="js-report-hidden" value="">
                <div class="js-report-editor"
                     data-placeholder="Detail the patient's progress..."
                     data-height="180"></div>
            `;
            return row;
        }

        function waitForSummernote() {
            if (typeof jQuery === 'undefined' || typeof jQuery.fn.summernote === 'undefined') {
                return setTimeout(waitForSummernote, 100);
            }

            rows.querySelectorAll('[data-report-row]').forEach(initEditor);
        }

        addButton.addEventListener('click', function () {
            const row = buildRow(nextIndex++);
            rows.appendChild(row);
            initEditor(row);
            syncRemoveButtons();
        });

        rows.addEventListener('click', function (event) {
            const button = event.target.closest('[data-remove-report-row]');
            if (!button) return;

            button.closest('[data-report-row]').remove();
            syncRemoveButtons();
        });

        $(addButton).closest('form').on('submit', syncAllEditors);

        syncRemoveButtons();
        waitForSummernote();
    })();
</script>
