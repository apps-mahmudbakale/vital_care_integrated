<div class="modal-header">
    <h5 class="modal-title">Edit HMO Group</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
</div>

<form method="POST"
      action="{{ $updateUrl }}"
      id="hmo-group-edit-form">
    @csrf
    @method('PUT')
    <div class="modal-body">

        <div class="mb-0">
            <label class="form-label">Group Name <span class="text-danger">*</span></label>
            <input type="text"
                   name="name"
                   class="form-control"
                   value="{{ $group->name }}"
                   required>
            <div class="form-text">The group name appears in plan listings and patient records.</div>
        </div>

    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary" id="hmoGroupEditBtn">
            <i class="ti tabler-check me-1"></i> Save Changes
        </button>
    </div>
</form>

<script>
(function () {
    const form = document.getElementById('hmo-group-edit-form');
    if (!form) return;

    form.addEventListener('submit', function (e) {
        e.preventDefault();

        const btn  = document.getElementById('hmoGroupEditBtn');
        const orig = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Saving…';

        const body = new FormData(form);

        fetch(form.action, {
            method: 'POST', // _method=PUT is in the body
            credentials: 'same-origin',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
            },
            body,
        })
        .then(r => r.json().then(d => ({ ok: r.ok, data: d })))
        .then(({ ok, data }) => {
            if (ok && data.success) {
                if (window.globalModalNotify) {
                    window.globalModalNotify({ type: 'success', message: data.message || 'Group updated.' });
                }
                $('#global-modal').modal('hide');
                setTimeout(() => window.location.reload(), 600);
            } else {
                const msg = (data.errors ? Object.values(data.errors).flat().join(' ') : null)
                          || data.message || 'Could not update the group.';
                if (window.globalModalNotify) {
                    window.globalModalNotify({ type: 'error', message: msg });
                }
                btn.disabled = false;
                btn.innerHTML = orig;
            }
        })
        .catch(() => { btn.disabled = false; btn.innerHTML = orig; });
    });
}());
</script>
