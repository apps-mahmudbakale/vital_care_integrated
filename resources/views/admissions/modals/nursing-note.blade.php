<div class="modal-header">
    <div>
        <h5 class="modal-title mb-0">Add Nursing Notes</h5>
        <small class="text-muted">
            {{ $admission->patient->user->FullName() }}
            · {{ $admission->admission_no }}
        </small>
    </div>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<form method="POST"
      action="{{ route('app.admissions.nursing-notes.store', $admission) }}"
      data-modal-form
      data-reload="1">
    @csrf
    <div class="modal-body">
        <p class="text-muted small mb-3">
            Add one note per editor. Empty editors are ignored.
        </p>

        <div id="nursing-note-rows">
            <div class="nursing-note-row mb-4" data-note-row>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <label class="form-label mb-0">Note</label>
                    <button type="button"
                            class="btn btn-icon btn-label-danger"
                            data-remove-note-row
                            title="Remove note"
                            aria-label="Remove note"
                            style="display: none;">
                        <i class="ti tabler-trash"></i>
                    </button>
                </div>
                <input type="hidden" name="notes[0][note]" class="js-note-hidden" value="">
                <div class="js-note-editor"
                     data-placeholder="Enter nursing observations..."
                     data-height="180"></div>
            </div>
        </div>

        <button type="button" class="btn btn-sm btn-label-primary" id="add-nursing-note-row">
            <i class="ti tabler-plus me-1"></i> Add another note
        </button>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary" data-loading-text="Saving...">
            <i class="ti tabler-check me-1"></i> Save Notes
        </button>
    </div>
</form>

<script>
    (function () {
        const rows = document.getElementById('nursing-note-rows');
        const addButton = document.getElementById('add-nursing-note-row');
        if (!rows || !addButton) return;

        let nextIndex = 1;

        function initEditor(row) {
            const $editor = $(row).find('.js-note-editor');
            const $hidden = $(row).find('.js-note-hidden');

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
            rows.querySelectorAll('[data-note-row]').forEach(function (row) {
                const $editor = $(row).find('.js-note-editor');
                const $hidden = $(row).find('.js-note-hidden');

                if ($editor.data('sn-ready')) {
                    $hidden.val($editor.summernote('code'));
                }
            });
        }

        function syncRemoveButtons() {
            const canRemove = rows.querySelectorAll('[data-note-row]').length > 1;

            rows.querySelectorAll('[data-remove-note-row]').forEach(function (button) {
                button.style.display = canRemove ? '' : 'none';
            });
        }

        function buildRow(index) {
            const row = document.createElement('div');
            row.className = 'nursing-note-row mb-4';
            row.setAttribute('data-note-row', '');
            row.innerHTML = `
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <label class="form-label mb-0">Note</label>
                    <button type="button"
                            class="btn btn-icon btn-label-danger"
                            data-remove-note-row
                            title="Remove note"
                            aria-label="Remove note">
                        <i class="ti tabler-trash"></i>
                    </button>
                </div>
                <input type="hidden" name="notes[${index}][note]" class="js-note-hidden" value="">
                <div class="js-note-editor"
                     data-placeholder="Enter nursing observations..."
                     data-height="180"></div>
            `;
            return row;
        }

        function waitForSummernote() {
            if (typeof jQuery === 'undefined' || typeof jQuery.fn.summernote === 'undefined') {
                return setTimeout(waitForSummernote, 100);
            }

            rows.querySelectorAll('[data-note-row]').forEach(initEditor);
        }

        addButton.addEventListener('click', function () {
            const row = buildRow(nextIndex++);
            rows.appendChild(row);
            initEditor(row);
            syncRemoveButtons();
        });

        rows.addEventListener('click', function (event) {
            const button = event.target.closest('[data-remove-note-row]');
            if (!button) return;

            button.closest('[data-note-row]').remove();
            syncRemoveButtons();
        });

        $(addButton).closest('form').on('submit', syncAllEditors);

        syncRemoveButtons();
        waitForSummernote();
    })();
</script>
