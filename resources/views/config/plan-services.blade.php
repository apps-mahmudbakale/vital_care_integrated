@extends('layouts.app')

@section('title', 'Plan Service Pricing')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Page header --}}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="py-3 mb-0">
            <span class="text-muted fw-light">Config /</span> Plan Service Pricing
        </h4>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addServiceModal">
            <i class="ti tabler-plus me-1"></i> Add Service
        </button>
    </div>

    {{-- Add Service Modal --}}
    <div class="modal fade" id="addServiceModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST" action="{{ route('app.config.plan-services.store') }}" id="addServiceForm">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">Add Service Item</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">

                        {{-- Category --}}
                        <div class="mb-3">
                            <label class="form-label">Category <span class="text-danger">*</span></label>
                            <select name="category" id="modalCategory"
                                    class="form-select @error('category') is-invalid @enderror" required>
                                <option value="">— Select category —</option>
                                @foreach($categories as $val => $label)
                                    <option value="{{ $val }}" {{ old('category') === $val ? 'selected' : '' }}>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                            @error('category')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Existing services under selected category --}}
                        <div class="mb-3 d-none" id="existingServiceWrap">
                            <label class="form-label">Select existing service</label>
                            <select name="serviceable_id" id="modalServiceable" class="form-select">
                                <option value="">— New / custom service —</option>
                            </select>
                            <div class="form-text">Choose an existing item or leave blank to enter a custom name below.</div>
                        </div>

                        {{-- Custom description (shown when no existing service selected) --}}
                        <div class="mb-3" id="descriptionWrap">
                            <label class="form-label">Service name <span class="text-danger" id="descRequired">*</span></label>
                            <input type="text" name="description" id="modalDescription"
                                   class="form-control @error('description') is-invalid @enderror"
                                   value="{{ old('description') }}"
                                   placeholder="e.g. General Consultation">
                            @error('description')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Default price --}}
                        <div class="mb-3">
                            <label class="form-label">Default Price (Private / self-pay)</label>
                            <input type="number" name="price"
                                   class="form-control @error('price') is-invalid @enderror"
                                   value="{{ old('price', 0) }}" step="0.01" min="0">
                            @error('price')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Service</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Plan selector --}}
    <div class="card mb-4">
        <div class="card-body">
            <div class="d-flex align-items-center gap-3 flex-wrap">
                <label class="form-label mb-0 fw-semibold text-nowrap">Billing Plan:</label>
                <form method="GET" action="{{ route('app.config.plan-services.index') }}"
                      class="d-flex align-items-center gap-2">
                    <select name="plan_id" class="form-select" style="max-width: 320px;"
                            onchange="this.form.submit()">
                        @foreach($plans as $plan)
                            <option value="{{ $plan->id }}"
                                {{ $selectedPlan->id === $plan->id ? 'selected' : '' }}>
                                {{ $plan->name }}
                            </option>
                        @endforeach
                    </select>
                </form>
                <span class="badge bg-label-primary fs-6 px-3 py-2">{{ $selectedPlan->name }}</span>

                <div class="ms-auto d-flex gap-2">
                    {{-- Export --}}
                    <div class="dropdown">
                        <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button"
                                data-bs-toggle="dropdown">
                            <i class="ti tabler-download me-1"></i> Export
                        </button>
                        <ul class="dropdown-menu">
                            <li>
                                <a class="dropdown-item"
                                   href="{{ route('app.config.plan-services.export', ['plan' => $selectedPlan->id, 'format' => 'xlsx']) }}">
                                    <i class="ti tabler-file-spreadsheet me-2"></i> Export XLSX
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item"
                                   href="{{ route('app.config.plan-services.export', ['plan' => $selectedPlan->id, 'format' => 'csv']) }}">
                                    <i class="ti tabler-file-text me-2"></i> Export CSV
                                </a>
                            </li>
                        </ul>
                    </div>

                    {{-- Import --}}
                    <button class="btn btn-sm btn-outline-primary" id="importBtn" type="button">
                        <i class="ti tabler-upload me-1"></i> Import
                    </button>
                    <input type="file" id="importFile" accept=".xlsx,.csv,.xls" class="d-none">
                </div>
            </div>
        </div>
    </div>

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

    {{-- Per-category tables --}}
    @forelse($itemsByCategory as $category => $items)
        @php
            $showProcedureCols = $category === 'procedures';
            $showFollowUp      = in_array($category, ['procedures', 'consultation']);
            $colCount          = 5 + ($showFollowUp ? 1 : 0) + ($showProcedureCols ? 2 : 0) + 4; // price+other+copay+covered+capitated+action
        @endphp
        <div class="card mb-5">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h5 class="mb-0">
                    <i class="ti tabler-category me-2 text-primary"></i>
                    {{ $categories[$category] ?? ucfirst($category) }}
                </h5>

                {{-- Bulk % increment --}}
                <form method="POST" action="{{ route('app.config.plan-services.bulk-increment') }}"
                      class="d-flex align-items-center gap-2">
                    @csrf
                    <input type="hidden" name="plan_id" value="{{ $selectedPlan->id }}">
                    <input type="hidden" name="category" value="{{ $category }}">
                    <div class="input-group" style="width: 230px;">
                        <input type="number" name="percent" class="form-control form-control-sm"
                               placeholder="% increment" min="0" step="0.01" required>
                        <button type="submit" class="btn btn-sm btn-outline-primary">
                            <i class="ti tabler-trending-up me-1"></i> Apply
                        </button>
                    </div>
                </form>
            </div>

            <div class="table-responsive">
                <table class="table table-hover table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Service</th>
                            <th>Price</th>
                            @if($showFollowUp)  <th>Follow-up</th> @endif
                            @if($showProcedureCols) <th>Theatre</th><th>Anaesthesia</th><th>Surgeon</th> @endif
                            <th>Other</th>
                            <th>Co-Pay%</th>
                            <th title="If unchecked, this plan does not cover the service — the patient pays the self-pay price.">Covered</th>
                            <th>Capitated</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody class="table-border-bottom-0">
                        @foreach($items as $item)
                            @php
                                $cost = $item->costs->first() ?? new \App\Models\ServiceItemCost([
                                    'price' => 0, 'follow_up' => 0, 'theatre' => 0,
                                    'anaesthesia' => 0, 'surgeon' => 0, 'other' => 0,
                                    'co_pay' => 100, 'capitated' => false, 'is_covered' => true,
                                ]);
                                $formId = 'item-form-' . $item->id;
                            @endphp
                            <tr>
                                <td><span class="fw-medium">{{ $item->description }}</span></td>
                                <td>
                                    <input form="{{ $formId }}" type="number" name="price"
                                           value="{{ old('price', $cost->price ?? 0) }}"
                                           class="form-control form-control-sm @error('price') is-invalid @enderror"
                                           step="0.01" min="0" style="width: 90px;">
                                </td>
                                @if($showFollowUp)
                                <td>
                                    <input form="{{ $formId }}" type="number" name="follow_up"
                                           value="{{ old('follow_up', $cost->follow_up ?? 0) }}"
                                           class="form-control form-control-sm"
                                           step="0.01" min="0" style="width: 90px;">
                                </td>
                                @endif
                                @if($showProcedureCols)
                                <td>
                                    <input form="{{ $formId }}" type="number" name="theatre"
                                           value="{{ old('theatre', $cost->theatre ?? 0) }}"
                                           class="form-control form-control-sm"
                                           step="0.01" min="0" style="width: 90px;">
                                </td>
                                <td>
                                    <input form="{{ $formId }}" type="number" name="anaesthesia"
                                           value="{{ old('anaesthesia', $cost->anaesthesia ?? 0) }}"
                                           class="form-control form-control-sm"
                                           step="0.01" min="0" style="width: 90px;">
                                </td>
                                <td>
                                    <input form="{{ $formId }}" type="number" name="surgeon"
                                           value="{{ old('surgeon', $cost->surgeon ?? 0) }}"
                                           class="form-control form-control-sm"
                                           step="0.01" min="0" style="width: 90px;">
                                </td>
                                @endif
                                <td>
                                    <input form="{{ $formId }}" type="number" name="other"
                                           value="{{ old('other', $cost->other ?? 0) }}"
                                           class="form-control form-control-sm"
                                           step="0.01" min="0" style="width: 90px;">
                                </td>
                                <td>
                                    <input form="{{ $formId }}" type="number" name="co_pay"
                                           value="{{ old('co_pay', $cost->co_pay ?? 100) }}"
                                           class="form-control form-control-sm @error('co_pay') is-invalid @enderror"
                                           min="0" max="100" style="width: 65px;">
                                </td>
                                <td class="text-center">
                                    <div class="form-check d-flex justify-content-center mb-0">
                                        <input form="{{ $formId }}" type="checkbox" name="is_covered" value="1"
                                               class="form-check-input"
                                               {{ old('is_covered', $cost->is_covered ?? true) ? 'checked' : '' }}>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <div class="form-check d-flex justify-content-center mb-0">
                                        <input form="{{ $formId }}" type="checkbox" name="capitated" value="1"
                                               class="form-check-input"
                                               {{ old('capitated', $cost->capitated ?? false) ? 'checked' : '' }}>
                                    </div>
                                </td>
                                <td>
                                    <button form="{{ $formId }}" type="submit" class="btn btn-sm btn-primary">
                                        <i class="ti tabler-device-floppy"></i>
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Row-level forms (outside table for valid HTML) --}}
            @foreach($items as $item)
                @php $formId = 'item-form-' . $item->id; @endphp
                <form id="{{ $formId }}" method="POST"
                      action="{{ route('app.config.plan-services.update', 0) }}">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="service_item_id" value="{{ $item->id }}">
                    <input type="hidden" name="plan_id" value="{{ $selectedPlan->id }}">
                </form>
            @endforeach

        </div>
    @empty
        <div class="card">
            <div class="card-body text-center py-5">
                <i class="ti tabler-database-off fs-1 text-muted mb-3 d-block"></i>
                <p class="text-muted mb-0">
                    No service items found. Click "Add Service" to create one, or run the backfill seeder.
                </p>
            </div>
        </div>
    @endforelse

</div>
@endsection

@push('scripts')
<script>
(function () {
    const categorySelect   = document.getElementById('modalCategory');
    const existingWrap     = document.getElementById('existingServiceWrap');
    const serviceableSelect = document.getElementById('modalServiceable');
    const descriptionWrap  = document.getElementById('descriptionWrap');
    const descInput        = document.getElementById('modalDescription');
    const descRequired     = document.getElementById('descRequired');
    const ajaxUrl          = '{{ route("app.config.plan-services.serviceables") }}';
    const csrfToken        = '{{ csrf_token() }}';

    function toggleDescriptionRequired() {
        const hasExisting = serviceableSelect.value !== '';
        descInput.required = !hasExisting;
        descRequired.classList.toggle('d-none', hasExisting);
        descriptionWrap.classList.toggle('d-none', hasExisting);
    }

    categorySelect.addEventListener('change', function () {
        const category = this.value;
        existingWrap.classList.add('d-none');
        serviceableSelect.innerHTML = '<option value="">— New / custom service —</option>';
        descriptionWrap.classList.remove('d-none');
        descInput.required = true;
        descRequired.classList.remove('d-none');

        if (!category) return;

        fetch(ajaxUrl + '?category=' + encodeURIComponent(category), {
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
        })
        .then(r => r.json())
        .then(items => {
            if (items.length > 0) {
                items.forEach(item => {
                    const opt = document.createElement('option');
                    opt.value = item.id;
                    opt.textContent = item.name;
                    serviceableSelect.appendChild(opt);
                });
                existingWrap.classList.remove('d-none');
            }
        });
    });

    serviceableSelect.addEventListener('change', toggleDescriptionRequired);

    // Import via fetch
    const importBtn  = document.getElementById('importBtn');
    const importFile = document.getElementById('importFile');
    const importUrl  = '{{ route("app.config.plan-services.import", ["plan" => $selectedPlan->id]) }}';
    const resultModal = new bootstrap.Modal(document.getElementById('importResultModal'));
    const resultBody  = document.getElementById('importResultBody');

    importBtn.addEventListener('click', () => importFile.click());

    importFile.addEventListener('change', function () {
        if (!this.files.length) return;

        const formData = new FormData();
        formData.append('file', this.files[0]);
        formData.append('_token', csrfToken);

        resultBody.innerHTML = '<div class="text-center py-3"><div class="spinner-border text-primary" role="status"></div><p class="mt-2 mb-0">Importing…</p></div>';
        resultModal.show();

        fetch(importUrl, { method: 'POST', body: formData })
            .then(r => r.json())
            .then(data => {
                let html = `<div class="alert alert-success mb-3">
                    <strong>${data.imported}</strong> service(s) imported successfully.
                </div>`;

                if (data.failures && data.failures.length) {
                    html += `<p class="text-danger fw-semibold mb-1">${data.failures.length} row(s) failed:</p>
                    <ul class="small mb-0">`;
                    data.failures.forEach(f => {
                        html += `<li>Row ${f.row}: ${f.reason}</li>`;
                    });
                    html += '</ul>';
                }

                resultBody.innerHTML = html;
                importFile.value = '';

                // Reload page after short delay so updated prices show
                if (data.imported > 0) {
                    setTimeout(() => window.location.reload(), 2000);
                }
            })
            .catch(() => {
                resultBody.innerHTML = '<div class="alert alert-danger">Import failed. Please check the file format and try again.</div>';
                importFile.value = '';
            });
    });

    // Re-open Add Service modal if validation failed
    @if($errors->any() && old('category'))
        document.addEventListener('DOMContentLoaded', function () {
            new bootstrap.Modal(document.getElementById('addServiceModal')).show();
        });
    @endif
}());
</script>
@endpush
