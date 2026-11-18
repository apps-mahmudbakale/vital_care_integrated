@extends('layouts.app')

@section('title', 'Billing Plans')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="py-3 mb-0">
            <span class="text-muted fw-light">Settings /</span> Billing Plans
        </h4>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addPlanModal">
            <i class="ti tabler-plus me-1"></i> New Plan
        </button>
    </div>

    {{-- Add Plan Modal --}}
    <div class="modal fade" id="addPlanModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST" action="{{ route('app.settings.plans.store') }}">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">New Billing Plan</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Plan Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
                                   value="{{ old('name') }}" required>
                            @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-6">
                                <label class="form-label">Code</label>
                                <input type="text" name="code" class="form-control @error('code') is-invalid @enderror"
                                       value="{{ old('code') }}" placeholder="e.g. NHIS">
                                @error('code') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-6">
                                <label class="form-label">Coverage Limit (₦)</label>
                                <input type="number" name="coverage_limit" class="form-control"
                                       value="{{ old('coverage_limit') }}" step="0.01" min="0" placeholder="No limit">
                            </div>
                        </div>
                        <div class="mb-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_insurance" value="1"
                                       id="newPlanIsInsurance" {{ old('is_insurance') ? 'checked' : '' }}>
                                <label class="form-check-label" for="newPlanIsInsurance">Insurance Plan</label>
                            </div>
                            <div class="form-text">Leave unchecked for private / self-pay plans.</div>
                        </div>
                        <div class="mb-0">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_default" value="1"
                                       id="newPlanIsDefault" {{ old('is_default') ? 'checked' : '' }}>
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
            </div>
        </div>
    </div>

    {{-- Edit Plan Modal --}}
    <div class="modal fade" id="editPlanModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST" id="editPlanForm">
                    @csrf
                    @method('PUT')
                    <div class="modal-header">
                        <h5 class="modal-title">Edit Plan</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Plan Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="editPlanName" class="form-control" required>
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-6">
                                <label class="form-label">Code</label>
                                <input type="text" name="code" id="editPlanCode" class="form-control">
                            </div>
                            <div class="col-6">
                                <label class="form-label">Coverage Limit (₦)</label>
                                <input type="number" name="coverage_limit" id="editPlanCoverageLimit" class="form-control" step="0.01" min="0">
                            </div>
                        </div>
                        <div class="mb-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_insurance" value="1" id="editPlanIsInsurance">
                                <label class="form-check-label" for="editPlanIsInsurance">Insurance Plan</label>
                            </div>
                        </div>
                        <div class="mb-0">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_default" value="1" id="editPlanIsDefault">
                                <label class="form-check-label" for="editPlanIsDefault">Default Plan</label>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Copy Plan Modal --}}
    <div class="modal fade" id="copyPlanModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST" id="copyPlanForm">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">Copy Plan</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <p class="text-muted small">All service pricing from <strong id="copySourceName"></strong> will be copied to the new plan.</p>
                        <div class="mb-3">
                            <label class="form-label">New Plan Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="copyPlanName" class="form-control" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Copy & Create</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Import Result Modal --}}
    <div class="modal fade" id="importResultModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Import Result</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="importResultBody">
                    <div class="text-center py-3">
                        <div class="spinner-border text-primary" role="status"></div>
                        <p class="mt-2 mb-0">Importing…</p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    {{-- Hidden file input for import --}}
    <input type="file" id="importFileInput" accept=".xlsx,.csv,.xls" class="d-none">

    {{-- Plans Table --}}
    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Plan Name</th>
                            <th>Code</th>
                            <th>Type</th>
                            <th class="text-center">Services</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($plans as $plan)
                        <tr>
                            <td>
                                <span class="fw-semibold">{{ $plan->name }}</span>
                                @if(!$plan->is_insurance)
                                    <span class="badge bg-label-success ms-1">Private</span>
                                @endif
                                @if($plan->is_default)
                                    <span class="badge bg-label-primary ms-1">Default</span>
                                @endif
                            </td>
                            <td><code>{{ $plan->code ?? '—' }}</code></td>
                            <td>
                                @if($plan->is_insurance)
                                    <span class="badge bg-label-info">Insurance</span>
                                @else
                                    <span class="badge bg-label-secondary">Private</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <span class="badge bg-label-primary">{{ $plan->service_item_costs_count }}</span>
                            </td>
                            <td class="text-end">
                                <div class="d-flex justify-content-end gap-1 flex-wrap">
                                    {{-- View Services --}}
                                    <a href="{{ route('app.config.plan-services.index', ['plan_id' => $plan->id]) }}"
                                       class="btn btn-sm btn-primary" title="View Services">
                                        <i class="ti tabler-list-details"></i>
                                    </a>

                                    {{-- Export --}}
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-outline-secondary dropdown-toggle"
                                                data-bs-toggle="dropdown" title="Export">
                                            <i class="ti tabler-download"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li>
                                                <a class="dropdown-item"
                                                   href="{{ route('app.config.plan-services.export', ['plan' => $plan->id, 'format' => 'xlsx']) }}">
                                                    <i class="ti tabler-file-spreadsheet me-2"></i> Export XLSX
                                                </a>
                                            </li>
                                            <li>
                                                <a class="dropdown-item"
                                                   href="{{ route('app.config.plan-services.export', ['plan' => $plan->id, 'format' => 'csv']) }}">
                                                    <i class="ti tabler-file-text me-2"></i> Export CSV
                                                </a>
                                            </li>
                                        </ul>
                                    </div>

                                    {{-- Import --}}
                                    <button class="btn btn-sm btn-outline-primary import-btn" title="Import"
                                            data-plan-id="{{ $plan->id }}"
                                            data-import-url="{{ route('app.config.plan-services.import', ['plan' => $plan->id]) }}">
                                        <i class="ti tabler-upload"></i>
                                    </button>

                                    {{-- Copy --}}
                                    <button class="btn btn-sm btn-outline-info copy-btn" title="Copy Plan"
                                            data-plan-id="{{ $plan->id }}"
                                            data-plan-name="{{ $plan->name }}"
                                            data-copy-url="{{ route('app.settings.plans.copy', $plan->id) }}">
                                        <i class="ti tabler-copy"></i>
                                    </button>

                                    {{-- Edit --}}
                                    <button class="btn btn-sm btn-outline-warning edit-btn" title="Edit"
                                            data-plan-id="{{ $plan->id }}"
                                            data-plan-name="{{ $plan->name }}"
                                            data-is-insurance="{{ $plan->is_insurance ? '1' : '0' }}"
                                            data-code="{{ $plan->code }}"
                                            data-coverage-limit="{{ $plan->coverage_limit }}"
                                            data-is-default="{{ $plan->is_default ? '1' : '0' }}"
                                            data-edit-url="{{ route('app.settings.plans.update', $plan->id) }}">
                                        <i class="ti tabler-edit"></i>
                                    </button>

                                    {{-- Delete --}}
                                    <form method="POST"
                                          action="{{ route('app.settings.plans.destroy', $plan->id) }}"
                                          onsubmit="return confirm('Delete plan \'{{ addslashes($plan->name) }}\' and all its pricing? This cannot be undone.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                            <i class="ti tabler-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="text-center py-5 text-muted">
                                No plans found. Click "New Plan" to create one.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
(function () {
    const csrfToken = '{{ csrf_token() }}';

    // Edit plan
    document.querySelectorAll('.edit-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('editPlanName').value = this.dataset.planName;
            document.getElementById('editPlanIsInsurance').checked = this.dataset.isInsurance === '1';
            document.getElementById('editPlanCode').value = this.dataset.code || '';
            document.getElementById('editPlanCoverageLimit').value = this.dataset.coverageLimit || '';
            document.getElementById('editPlanIsDefault').checked = this.dataset.isDefault === '1';
            document.getElementById('editPlanForm').action = this.dataset.editUrl;
            new bootstrap.Modal(document.getElementById('editPlanModal')).show();
        });
    });

    // Copy plan
    document.querySelectorAll('.copy-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('copySourceName').textContent = this.dataset.planName;
            document.getElementById('copyPlanName').value = this.dataset.planName + ' (Copy)';
            document.getElementById('copyPlanForm').action = this.dataset.copyUrl;
            new bootstrap.Modal(document.getElementById('copyPlanModal')).show();
        });
    });

    // Import
    const importFileInput = document.getElementById('importFileInput');
    const importResultModal = new bootstrap.Modal(document.getElementById('importResultModal'));
    const importResultBody = document.getElementById('importResultBody');
    let activeImportUrl = '';

    document.querySelectorAll('.import-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            activeImportUrl = this.dataset.importUrl;
            importFileInput.value = '';
            importFileInput.click();
        });
    });

    importFileInput.addEventListener('change', function () {
        if (!this.files.length || !activeImportUrl) return;

        const formData = new FormData();
        formData.append('file', this.files[0]);
        formData.append('_token', csrfToken);

        importResultBody.innerHTML = '<div class="text-center py-3"><div class="spinner-border text-primary" role="status"></div><p class="mt-2 mb-0">Importing…</p></div>';
        importResultModal.show();

        fetch(activeImportUrl, { method: 'POST', body: formData })
            .then(r => r.json())
            .then(data => {
                let html = `<div class="alert alert-success mb-3"><strong>${data.imported}</strong> service(s) imported successfully.</div>`;
                if (data.failures && data.failures.length) {
                    html += `<p class="text-danger fw-semibold mb-1">${data.failures.length} row(s) failed:</p><ul class="small mb-0">`;
                    data.failures.forEach(f => { html += `<li>Row ${f.row}: ${f.reason}</li>`; });
                    html += '</ul>';
                }
                importResultBody.innerHTML = html;
                importFileInput.value = '';
                if (data.imported > 0) setTimeout(() => window.location.reload(), 2000);
            })
            .catch(() => {
                importResultBody.innerHTML = '<div class="alert alert-danger">Import failed. Check the file format and try again.</div>';
                importFileInput.value = '';
            });
    });
}());
</script>
@endpush
