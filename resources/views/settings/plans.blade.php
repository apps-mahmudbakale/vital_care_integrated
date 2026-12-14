@extends('layouts.app')

@section('title', 'Insurance / Billing Plans')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    <div class="d-flex justify-content-between align-items-center flex-wrap mb-4">
        <div>
            <h4 class="mb-1">Insurance / Billing Plans</h4>
            <p class="text-muted mb-0">Manage HMO plans and groups.</p>
        </div>
    </div>

    {{-- Tabs --}}
    <ul class="nav nav-tabs mb-0" id="billingTabs" role="tablist">
        <li class="nav-item">
            <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#hmo-plans" type="button">
                <i class="ti tabler-shield me-1"></i> HMO Plans
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#hmo-group" type="button">
                <i class="ti tabler-building me-1"></i> HMO Groups
            </button>
        </li>
    </ul>

    <div class="tab-content">

        {{-- ── HMO PLANS ─────────────────────────────────────────────────── --}}
        <div class="tab-pane fade show active" id="hmo-plans" role="tabpanel">
            <div class="card shadow-sm border-0 border-top-0 rounded-top-0">
                <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center py-3">
                    <h5 class="mb-0">HMO Plans</h5>
                    <a href="#"
                       class="btn btn-primary btn-sm"
                       data-bs-toggle="modal"
                       data-bs-target="#global-modal"
                       data-size="lg"
                       data-url="{{ route('app.settings.plans.create') }}">
                        <i class="ti tabler-plus me-1"></i> New
                    </a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Name</th>
                                <th>Group</th>
                                <th>Type</th>
                                <th class="text-center">Services</th>
                                <th class="text-end" width="60">*</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($plans as $plan)
                            <tr>
                                <td>
                                    <span class="fw-semibold">{{ $plan->name }}</span>
                                    @if($plan->code)
                                        <code class="ms-1 small text-muted">{{ $plan->code }}</code>
                                    @endif
                                    @if($plan->is_default)
                                        <span class="badge bg-label-primary ms-1">Default</span>
                                    @endif
                                </td>
                                <td>{{ $plan->hmoGroup?->name ?? '—' }}</td>
                                <td>
                                    @if($plan->is_insurance)
                                        <span class="badge bg-label-info">Insurance</span>
                                    @else
                                        <span class="badge bg-label-secondary">Private</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <a href="{{ route('app.config.plan-services.index', ['plan_id' => $plan->id]) }}"
                                       class="badge bg-label-primary text-decoration-none">
                                        {{ $plan->service_item_costs_count }}
                                    </a>
                                </td>
                                <td class="text-end p-0">
                                    <div class="dropdown">
                                        <button type="button"
                                                class="btn btn-sm btn-icon btn-outline-secondary border-0"
                                                data-bs-toggle="dropdown"
                                                aria-expanded="false">
                                            <i class="ti tabler-dots-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            {{-- Add Services --}}
                                            <li>
                                                <a class="dropdown-item"
                                                   href="#"
                                                   data-bs-toggle="modal"
                                                   data-bs-target="#global-modal"
                                                   data-size="lg"
                                                   data-url="{{ route('app.config.plan-services.create-modal', ['plan_id' => $plan->id]) }}">
                                                    <i class="ti tabler-plus me-2"></i> Add Service
                                                </a>
                                            </li>
                                            {{-- View Services --}}
                                            <li>
                                                <a class="dropdown-item"
                                                   href="{{ route('app.config.plan-services.index', ['plan_id' => $plan->id]) }}">
                                                    <i class="ti tabler-list-details me-2"></i> View Services
                                                </a>
                                            </li>
                                            {{-- Export --}}
                                            <li>
                                                <a class="dropdown-item export-plan-btn" href="#"
                                                   data-export-url="{{ route('app.config.plan-services.export', ['plan' => $plan->id, 'format' => 'xlsx']) }}">
                                                    <i class="ti tabler-file-spreadsheet me-2"></i> Export Services
                                                </a>
                                            </li>
                                            {{-- Import --}}
                                            <li>
                                                <a class="dropdown-item import-plan-btn" href="#"
                                                   data-import-url="{{ route('app.config.plan-services.import', ['plan' => $plan->id]) }}">
                                                    <i class="ti tabler-upload me-2"></i> Import Services
                                                </a>
                                            </li>
                                            {{-- Copy --}}
                                            <li>
                                                <a class="dropdown-item copy-plan-btn" href="#"
                                                   data-plan-id="{{ $plan->id }}"
                                                   data-plan-name="{{ $plan->name }}"
                                                   data-copy-url="{{ route('app.settings.plans.copy', $plan->id) }}">
                                                    <i class="ti tabler-copy me-2"></i> Copy Services to…
                                                </a>
                                            </li>
                                            <li><hr class="dropdown-divider"></li>
                                            {{-- Edit --}}
                                            <li>
                                                <a class="dropdown-item"
                                                   href="#"
                                                   data-bs-toggle="modal"
                                                   data-bs-target="#global-modal"
                                                   data-size="lg"
                                                   data-url="{{ route('app.settings.plans.edit', $plan->id) }}">
                                                    <i class="ti tabler-edit me-2"></i> Edit
                                                </a>
                                            </li>
                                            {{-- Delete --}}
                                            <li>
                                                <a class="dropdown-item text-danger delete-plan-btn" href="#"
                                                   data-plan-name="{{ $plan->name }}"
                                                   data-delete-url="{{ route('app.settings.plans.destroy', $plan->id) }}">
                                                    <i class="ti tabler-trash me-2"></i> Delete
                                                </a>
                                            </li>
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center py-5 text-muted">
                                    No plans yet. Click <strong>New</strong> to create one.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- ── HMO GROUPS ─────────────────────────────────────────────────── --}}
        <div class="tab-pane fade" id="hmo-group" role="tabpanel">
            <div class="card shadow-sm border-0 border-top-0 rounded-top-0">
                <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center py-3">
                    <h5 class="mb-0">HMO Groups</h5>
                    <a href="#"
                       class="btn btn-primary btn-sm"
                       data-bs-toggle="modal"
                       data-bs-target="#global-modal"
                       data-size="md"
                       data-url="{{ route('app.settings.hmo-groups.create') }}">
                        <i class="ti tabler-plus me-1"></i> New
                    </a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Name</th>
                                <th>Plans</th>
                                <th class="text-end" width="60">*</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($groups as $group)
                            <tr>
                                <td><span class="fw-semibold">{{ $group->name }}</span></td>
                                <td>
                                    <span class="badge bg-label-secondary">{{ $group->plans->count() }}</span>
                                </td>
                                <td class="text-end p-0">
                                    <div class="dropdown">
                                        <button type="button"
                                                class="btn btn-sm btn-icon btn-outline-secondary border-0"
                                                data-bs-toggle="dropdown"
                                                aria-expanded="false">
                                            <i class="ti tabler-dots-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li>
                                                <a class="dropdown-item"
                                                   href="#"
                                                   data-bs-toggle="modal"
                                                   data-bs-target="#global-modal"
                                                   data-size="md"
                                                   data-url="{{ route('app.settings.hmo-groups.edit', $group->id) }}">
                                                    <i class="ti tabler-edit me-2"></i> Edit
                                                </a>
                                            </li>
                                            <li>
                                                <a class="dropdown-item text-danger delete-group-btn" href="#"
                                                   data-group-name="{{ $group->name }}"
                                                   data-delete-url="{{ route('app.settings.hmo-groups.destroy', $group->id) }}">
                                                    <i class="ti tabler-trash me-2"></i> Delete
                                                </a>
                                            </li>
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="3" class="text-center py-5 text-muted">
                                    No groups yet. Click <strong>New</strong> to create one.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>{{-- /tab-content --}}
</div>

{{-- ── Copy plan modal ──────────────────────────────────────────────────────── --}}
<div class="modal fade" id="copyPlanModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" id="copyPlanForm">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Copy Services to…</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info small mb-3">
                        Service pricing from <strong id="copySourceName"></strong> will be copied to the plan you choose,
                        <strong>overriding</strong> any prices already set there.
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Copy To Plan <span class="text-danger">*</span></label>
                        <select name="target_plan_id" id="copyTargetPlan" class="form-select" required>
                            <option value="">— Select plan —</option>
                            @foreach($plans as $target)
                                <option value="{{ $target->id }}">{{ $target->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Categories <span class="text-muted fw-normal">(leave all unchecked for everything)</span></label>
                        <div class="row g-1">
                            @foreach($categories ?? [] as $catKey => $catLabel)
                                <div class="col-6">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="categories[]"
                                               value="{{ $catKey }}" id="copyCat{{ $catKey }}">
                                        <label class="form-check-label" for="copyCat{{ $catKey }}">{{ $catLabel }}</label>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <div class="mb-0">
                        <label class="form-label">Co-Pay Override <span class="text-muted fw-normal">(optional, 0–100)</span></label>
                        <input type="number" name="co_pay" class="form-control" min="0" max="100" step="1"
                               placeholder="Keep source co-pay if empty">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Copy Services</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Hidden forms for DELETE --}}
<form id="deletePlanForm"  method="POST" class="d-none">@csrf @method('DELETE')</form>
<form id="deleteGroupForm" method="POST" class="d-none">@csrf @method('DELETE')</form>

{{-- Hidden file input for import --}}
<input type="file" id="importFileInput" accept=".xlsx,.csv,.xls" class="d-none">

{{-- Import result modal --}}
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

@endsection

@push('scripts')
<script>
(function () {
    'use strict';

    const csrfToken = '{{ csrf_token() }}';

    // ── Delete plan ───────────────────────────────────────────────────────
    document.querySelectorAll('.delete-plan-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            if (!confirm(`Delete plan "${this.dataset.planName}" and all its pricing? This cannot be undone.`)) return;
            const form = document.getElementById('deletePlanForm');
            form.action = this.dataset.deleteUrl;
            form.submit();
        });
    });

    // ── Delete group ──────────────────────────────────────────────────────
    document.querySelectorAll('.delete-group-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            if (!confirm(`Delete group "${this.dataset.groupName}"? Plans in this group will be unlinked.`)) return;
            const form = document.getElementById('deleteGroupForm');
            form.action = this.dataset.deleteUrl;
            form.submit();
        });
    });

    // ── Copy plan modal ───────────────────────────────────────────────────
    document.querySelectorAll('.copy-plan-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('copySourceName').textContent = this.dataset.planName;
            const targetSelect = document.getElementById('copyTargetPlan');
            targetSelect.value = '';
            [...targetSelect.options].forEach(o => {
                o.disabled = (o.value === this.dataset.planId);
            });
            document.querySelectorAll('#copyPlanModal input[name="categories[]"]').forEach(cb => cb.checked = false);
            const coPayInput = document.querySelector('#copyPlanModal input[name="co_pay"]');
            if (coPayInput) coPayInput.value = '';
            document.getElementById('copyPlanForm').action = this.dataset.copyUrl;
            new bootstrap.Modal(document.getElementById('copyPlanModal')).show();
        });
    });

    // ── Export (direct link) ──────────────────────────────────────────────
    document.querySelectorAll('.export-plan-btn').forEach(btn => {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            window.location.href = this.dataset.exportUrl;
        });
    });

    // ── Import ────────────────────────────────────────────────────────────
    const importFileInput  = document.getElementById('importFileInput');
    const importResultBody = document.getElementById('importResultBody');
    const importResultModal = new bootstrap.Modal(document.getElementById('importResultModal'));
    let activeImportUrl = '';

    document.querySelectorAll('.import-plan-btn').forEach(btn => {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            activeImportUrl = this.dataset.importUrl;
            importFileInput.value = '';
            importFileInput.click();
        });
    });

    importFileInput.addEventListener('change', function () {
        if (!this.files.length || !activeImportUrl) return;
        const fd = new FormData();
        fd.append('file', this.files[0]);
        fd.append('_token', csrfToken);
        importResultBody.innerHTML = '<div class="text-center py-3"><div class="spinner-border text-primary" role="status"></div><p class="mt-2 mb-0">Importing…</p></div>';
        importResultModal.show();
        fetch(activeImportUrl, { method: 'POST', body: fd })
            .then(r => r.json())
            .then(data => {
                let html = `<div class="alert alert-success mb-3"><strong>${data.imported}</strong> service(s) imported.</div>`;
                if (data.failures?.length) {
                    html += `<p class="text-danger fw-semibold mb-1">${data.failures.length} row(s) failed:</p><ul class="small mb-0">`;
                    data.failures.forEach(f => { html += `<li>Row ${f.row}: ${f.reason}</li>`; });
                    html += '</ul>';
                }
                importResultBody.innerHTML = html;
                importFileInput.value = '';
                if (data.imported > 0) setTimeout(() => window.location.reload(), 1800);
            })
            .catch(() => {
                importResultBody.innerHTML = '<div class="alert alert-danger">Import failed. Check the file format.</div>';
                importFileInput.value = '';
            });
    });

}());
</script>
@endpush
