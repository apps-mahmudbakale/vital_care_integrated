<div class="modal-header">
    <h5 class="modal-title">New HMO Plan</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
</div>

<form method="POST"
      action="{{ $storeUrl }}"
      id="hmo-plan-create-form"
      data-modal-form
      data-refresh="plans-table">
    @csrf
    <div class="modal-body">

        {{-- Name + Code --}}
        <div class="row g-3 mb-3">
            <div class="col-md-8">
                <label class="form-label">Plan Name <span class="text-danger">*</span></label>
                <input type="text" name="name" class="form-control" placeholder="e.g. NHIS Standard" required autofocus>
            </div>
            <div class="col-md-4">
                <label class="form-label">Code</label>
                <input type="text" name="code" class="form-control" placeholder="e.g. NHIS">
            </div>
        </div>

        {{-- Group --}}
        <div class="mb-3">
            <label class="form-label">HMO Group</label>
            <select name="hmo_id" class="form-select">
                <option value="">— None —</option>
                @foreach($groups as $g)
                    <option value="{{ $g->id }}">{{ $g->name }}</option>
                @endforeach
            </select>
        </div>

        {{-- Contact --}}
        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label class="form-label">Phone</label>
                <input type="text" name="phone" class="form-control" placeholder="e.g. 08012345678">
            </div>
            <div class="col-md-6">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" placeholder="hmo@example.com">
            </div>
        </div>

        {{-- Address --}}
        <div class="mb-3">
            <label class="form-label">Address</label>
            <textarea name="address" class="form-control" rows="2" placeholder="Optional"></textarea>
        </div>

        {{-- Coverage limit --}}
        <div class="mb-3">
            <label class="form-label">Coverage Limit (₦)</label>
            <input type="number" name="coverage_limit" class="form-control"
                   step="0.01" min="0" placeholder="Leave blank for no limit">
        </div>

        {{-- Enrollment + Max beneficiaries --}}
        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label class="form-label">Enrollment Amount (₦)</label>
                <input type="number" name="enrollment_amount" class="form-control"
                       step="0.01" min="0" placeholder="0.00">
                <div class="form-text">One-off fee charged when a patient enrols on this plan.</div>
            </div>
            <div class="col-md-6">
                <label class="form-label">Max Beneficiaries</label>
                <input type="number" name="max_no" class="form-control"
                       min="1" step="1" placeholder="Leave blank for unlimited">
                <div class="form-text">Maximum number of patients allowed on this plan.</div>
            </div>
        </div>

        {{-- Toggles --}}
        <div class="mb-2">
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" name="is_insurance" value="1" id="newPlanIsInsurance">
                <label class="form-check-label" for="newPlanIsInsurance">Insurance Plan</label>
            </div>
            <div class="form-text">Leave unchecked for private / self-pay plans.</div>
        </div>
        <div class="mb-0">
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" name="is_default" value="1" id="newPlanIsDefault">
                <label class="form-check-label" for="newPlanIsDefault">Default Plan</label>
            </div>
            <div class="form-text">Used for patients without an active insurance plan.</div>
        </div>

    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">Create Plan</button>
    </div>
</form>

<script>
(function () {
    const form = document.getElementById('hmo-plan-create-form');
    if (!form) return;

    form.addEventListener('submit', function (e) {
        e.preventDefault();

        const btn    = form.querySelector('[type="submit"]');
        const orig   = btn.textContent;
        btn.disabled = true;
        btn.textContent = 'Saving…';

        fetch(form.action, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
            },
            body: new FormData(form),
        })
        .then(r => r.json().then(d => ({ ok: r.ok, data: d })))
        .then(({ ok, data }) => {
            if (ok || data.success) {
                if (window.globalModalNotify) {
                    window.globalModalNotify({ type: 'success', message: data.message || 'Plan created.' });
                }
                $('#global-modal').modal('hide');
                setTimeout(() => window.location.reload(), 800);
            } else {
                if (window.globalModalNotify) {
                    window.globalModalNotify({ type: 'error', message: data.message || 'Could not save the plan.' });
                }
                btn.disabled = false;
                btn.textContent = orig;
            }
        })
        .catch(() => {
            btn.disabled = false;
            btn.textContent = orig;
        });
    });
}());
</script>
