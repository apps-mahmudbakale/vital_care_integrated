<div class="modal-header">
    <h5 class="modal-title">Edit HMO Plan</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
</div>

<form method="POST"
      action="{{ $updateUrl }}"
      id="hmo-plan-edit-form"
      data-modal-form
      data-refresh="plans-table">
    @csrf
    @method('PUT')
    <div class="modal-body">

        {{-- Name + Code --}}
        <div class="row g-3 mb-3">
            <div class="col-md-8">
                <label class="form-label">Plan Name <span class="text-danger">*</span></label>
                <input type="text" name="name" class="form-control"
                       value="{{ $plan->name }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Code</label>
                <input type="text" name="code" class="form-control"
                       value="{{ $plan->code }}" placeholder="e.g. NHIS">
            </div>
        </div>

        {{-- Group --}}
        <div class="mb-3">
            <label class="form-label">HMO Group</label>
            <select name="hmo_id" class="form-select">
                <option value="">— None —</option>
                @foreach($groups as $g)
                    <option value="{{ $g->id }}" {{ $plan->hmo_id == $g->id ? 'selected' : '' }}>
                        {{ $g->name }}
                    </option>
                @endforeach
            </select>
        </div>

        {{-- Contact --}}
        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label class="form-label">Phone</label>
                <input type="text" name="phone" class="form-control"
                       value="{{ $plan->phone }}" placeholder="e.g. 08012345678">
            </div>
            <div class="col-md-6">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control"
                       value="{{ $plan->email }}" placeholder="hmo@example.com">
            </div>
        </div>

        {{-- Address --}}
        <div class="mb-3">
            <label class="form-label">Address</label>
            <textarea name="address" class="form-control" rows="2">{{ $plan->address }}</textarea>
        </div>

        {{-- Coverage limit --}}
        <div class="mb-3">
            <label class="form-label">Coverage Limit (₦)</label>
            <input type="number" name="coverage_limit" class="form-control"
                   step="0.01" min="0"
                   value="{{ $plan->coverage_limit }}"
                   placeholder="Leave blank for no limit">
        </div>

        {{-- Enrollment + Max beneficiaries --}}
        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label class="form-label">Enrollment Amount (₦)</label>
                <input type="number" name="enrollment_amount" class="form-control"
                       step="0.01" min="0"
                       value="{{ $plan->enrollment_amount }}"
                       placeholder="0.00">
                <div class="form-text">One-off fee charged when a patient enrols on this plan.</div>
            </div>
            <div class="col-md-6">
                <label class="form-label">Max Beneficiaries</label>
                <input type="number" name="max_no" class="form-control"
                       min="1" step="1"
                       value="{{ $plan->max_no }}"
                       placeholder="Leave blank for unlimited">
                <div class="form-text">Maximum number of patients allowed on this plan.</div>
            </div>
        </div>

        {{-- Toggles --}}
        <div class="mb-2">
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" name="is_insurance"
                       value="1" id="editPlanIsInsurance"
                       {{ $plan->is_insurance ? 'checked' : '' }}>
                <label class="form-check-label" for="editPlanIsInsurance">Insurance Plan</label>
            </div>
            <div class="form-text">Leave unchecked for private / self-pay plans.</div>
        </div>
        <div class="mb-0">
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" name="is_default"
                       value="1" id="editPlanIsDefault"
                       {{ $plan->is_default ? 'checked' : '' }}>
                <label class="form-check-label" for="editPlanIsDefault">Default Plan</label>
            </div>
            <div class="form-text">Used for patients without an active insurance plan.</div>
        </div>

    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">Save Changes</button>
    </div>
</form>

<script>
(function () {
    const form = document.getElementById('hmo-plan-edit-form');
    if (!form) return;

    form.addEventListener('submit', function (e) {
        e.preventDefault();

        const btn    = form.querySelector('[type="submit"]');
        const orig   = btn.textContent;
        btn.disabled = true;
        btn.textContent = 'Saving…';

        const body = new FormData(form);
        // FormData doesn't send unchecked checkboxes — explicitly zero them
        if (!form.querySelector('[name="is_insurance"]').checked) body.set('is_insurance', '0');
        if (!form.querySelector('[name="is_default"]').checked)   body.set('is_default',   '0');

        fetch(form.action, {
            method: 'POST', // _method=PUT is in the form body
            credentials: 'same-origin',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
            },
            body,
        })
        .then(r => r.json().then(d => ({ ok: r.ok, data: d })))
        .then(({ ok, data }) => {
            if (ok || data.success) {
                if (window.globalModalNotify) {
                    window.globalModalNotify({ type: 'success', message: data.message || 'Plan updated.' });
                }
                $('#global-modal').modal('hide');
                setTimeout(() => window.location.reload(), 800);
            } else {
                if (window.globalModalNotify) {
                    window.globalModalNotify({ type: 'error', message: data.message || 'Could not update the plan.' });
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
