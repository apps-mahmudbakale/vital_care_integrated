<div class="modal-header">
    <h5 class="modal-title">New HMO Group</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
</div>

<form method="POST"
      action="{{ $storeUrl }}"
      id="hmo-group-create-form">
    @csrf
    <div class="modal-body">

        <div class="mb-0">
            <label class="form-label">Group Name <span class="text-danger">*</span></label>
            <input type="text"
                   name="name"
                   class="form-control"
                   placeholder="e.g. NHIS, Leadway Health HMO"
                   required
                   autofocus>
            <div class="form-text">The group name appears in plan listings and patient records.</div>
        </div>

    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary" id="hmoGroupCreateBtn">
            <i class="ti tabler-plus me-1"></i> Create Group
        </button>
    </div>
</form>

<script>
(function () {
    const form = document.getElementById('hmo-group-create-form');
    if (!form) return;

    form.addEventListener('submit', function (e) {
        e.preventDefault();

        const btn  = document.getElementById('hmoGroupCreateBtn');
        const orig = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Saving…';

        fetch(form.action, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
            },
            body: new FormData(form),
        })
        .then(r => r.json().then(d => ({ ok: r.ok, data: d })))
        .then(({ ok, data }) => {
            if (ok && data.success) {
                if (window.globalModalNotify) {
                    window.globalModalNotify({ type: 'success', message: data.message || 'Group created.' });
                }
                $('#global-modal').modal('hide');
                setTimeout(() => window.location.reload(), 600);
            } else {
                const msg = (data.errors ? Object.values(data.errors).flat().join(' ') : null)
                          || data.message || 'Could not save the group.';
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
