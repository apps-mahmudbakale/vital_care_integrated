<div id="drug-requests-root" class="position-relative" wire:loading.class="opacity-50" style="transition:opacity .15s ease">
    <div wire:loading class="position-absolute top-50 start-50 translate-middle" style="z-index:20">
        <div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading…</span></div>
    </div>
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="mb-0">Pharmacy Requests</h4>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newDrugRequestModal">
            <i class="ti tabler-plus me-1"></i> New Drug Request
        </button>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-md-4" wire:ignore>
                    <label class="form-label">Search Patient</label>
                    <select id="patient-select-idx" class="form-select select2" data-placeholder="Search by name, hospital no. or phone…">
                        <option value=""></option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Status</label>
                    <select wire:model.live="status" class="form-select">
                        <option value="">All Status</option>
                        <option value="pending">Pending</option>
                        <option value="partially_fulfilled">Partially Fulfilled</option>
                        <option value="packaged">Packaged</option>
                        <option value="done">Done</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                </div>
                <div class="col-md-5">
                    <button type="button" wire:click="$refresh" class="btn btn-primary me-2">
                        <i class="icon-base ti tabler-refresh me-1"></i> Refresh
                    </button>
                    <button type="button" wire:click="resetFilters" class="btn btn-label-secondary">
                        <i class="icon-base ti tabler-x me-1"></i> Clear Filters
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Pending requests count --}}
    @if($status !== 'packaged' && $status !== 'done')
    <div class="card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Pending Requests</h5>
            <span class="badge bg-label-primary">{{ optional($status === 'pending' ? $drugRequests : \App\Models\DrugRequest::where('status', 'pending'))->count() ?: 0 }}</span>
        </div>
        <div class="card-body p-3">
            @if($status !== 'packaged' && $status !== 'done')
            @php $pendingRequests = $status ? \App\Models\DrugRequest::where('status', $status) : \App\Models\DrugRequest::where('status', 'pending'); @endphp
            @if($pendingRequests->count())
            @foreach($pendingRequests->take(5)->get() as $request)
            <div class="d-flex align-items-center py-2 border-b">
                <a href="{{ route('app.drug-requests.show', $request->id) }}" class="fw-medium text-truncate me-3" style="max-width: 200px;">
                    {{ $request->patient->user->FullName() }}
                </a>
                <span class="text-muted small flex-grow-1">{{ $request->generic->name ?: ($request->drug->name ?? 'Medication') }}</span>
                <span class="text-muted small">{{ $request->quantity }}x</span>
                <span class="text-primary small ms-2">Open</span>
            </div>
            @endforeach
            @if($pendingRequests->count() > 5)
            <div class="d-flex align-items-center py-2 border-b">
                <span class="text-muted small flex-grow-1">+{{ $pendingRequests->count() - 5 }} more</span>
            </div>
            @endif
            @else
            <p class="text-muted small mb-0">No pending requests.</p>
            @endif
            @endif
        </div>
    </div>
    @endif

    {{-- Awaiting Collection count --}}
    @if($status !== 'pending' && $status !== 'cancelled')
    <div class="card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Awaiting Collection</h5>
            <span class="badge bg-label-secondary">{{ optional($status === 'packaged' || $status === 'done' ? $drugRequests : \App\Models\DrugRequest::whereIn('status', ['packaged', 'done']))->count() ?: 0 }}</span>
        </div>
        <div class="card-body p-3">
            @if($status !== 'pending' && $status !== 'cancelled')
            @php $collectingRequests = $status ? \App\Models\DrugRequest::where('status', $status) : \App\Models\DrugRequest::whereIn('status', ['packaged', 'done']); @endphp
            @if($collectingRequests->count())
            @foreach($collectingRequests->take(5)->get() as $request)
            <div class="d-flex align-items-center py-2 border-b">
                <a href="{{ route('app.drug-requests.show', $request->id) }}" class="fw-medium text-truncate me-3" style="max-width: 200px;">
                    {{ $request->patient->user->FullName() }}
                </a>
                <span class="text-muted small flex-grow-1">{{ $request->generic->name ?: ($request->drug->name ?? 'Medication') }}</span>
                <span class="text-success small">{{ $request->quantity }}x</span>
                <span class="text-secondary small ms-2">Collect</span>
            </div>
            @endforeach
            @if($collectingRequests->count() > 5)
            <div class="d-flex align-items-center py-2 border-b">
                <span class="text-muted small flex-grow-1">+{$collectingRequests->count() - 5} more</span>
            </div>
            @endif
            @else
            <p class="text-muted small mb-0">No prescriptions awaiting collection.</p>
            @endif
            @endif
        </div>
    </div>
    @endif

    @push('scripts')
    <script>
    document.addEventListener('livewire:init', function () {

        // ── get the DrugRequests component instance ───────────────────────────
        function getDrugComponent() {
            const el = document.getElementById('drug-requests-root');
            if (!el) return null;
            const root = el.hasAttribute('wire:id') ? el : el.closest('[wire\\:id]');
            return root ? Livewire.find(root.getAttribute('wire:id')) : null;
        }

        // ── patient filter select2 ────────────────────────────────────────────
        function initPatientSelect2() {
            const $sel = $('#patient-select-idx');
            if (!$sel.length || $sel.hasClass('select2-hidden-accessible')) return;
            $sel.select2({
                placeholder: 'Search by name, hospital no. or phone…',
                allowClear: true,
                width: '100%',
                minimumInputLength: 2,
                ajax: {
                    url: '{{ route("app.patients.search") }}',
                    dataType: 'json',
                    delay: 300,
                    data: function (params) { return { q: params.term }; },
                    processResults: function (data) {
                        return {
                            results: data.map(function (p) {
                                return {
                                    id: p.id,
                                    text: p.name + ' (' + p.hospital_no + ')',
                                    name: p.name,
                                    hospital_no: p.hospital_no,
                                    phone: p.phone || '',
                                };
                            })
                        };
                    },
                    cache: true,
                },
                templateResult: function (p) {
                    if (p.loading || !p.name) return p.text;
                    return $('<div class="d-flex flex-column py-1">' +
                        '<span class="fw-semibold">' + p.name + '</span>' +
                        '<small class="text-muted">' +
                            '<i class="ti tabler-id-badge me-1"></i>' + p.hospital_no +
                            (p.phone ? ' &nbsp;|&nbsp; <i class="ti tabler-phone me-1"></i>' + p.phone : '') +
                        '</small></div>');
                },
                templateSelection: function (p) {
                    return p.name ? p.name + ' (' + p.hospital_no + ')' : p.text;
                },
            }).on('change', function () {
                const cmp = getDrugComponent();
                if (cmp) cmp.set('patientId', $(this).val() || '');
            });
        }

        // ── new request modal: patient select2 ───────────────────────────────
        function initNewPatientSelect2() {
            const $sel = $('#new-drug-patient-select');
            if (!$sel.length || $sel.hasClass('select2-hidden-accessible')) return;
            $sel.select2({
                placeholder: 'Search by name, hospital no. or phone…',
                allowClear: true,
                width: '100%',
                dropdownParent: $('#newDrugRequestModal'),
                minimumInputLength: 2,
                ajax: {
                    url: '{{ route("app.patients.search") }}',
                    dataType: 'json',
                    delay: 300,
                    data: function (params) { return { q: params.term }; },
                    processResults: function (data) {
                        return {
                            results: data.map(function (p) {
                                return {
                                    id: p.id,
                                    text: p.name + ' — ' + p.hospital_no + (p.phone ? ' — ' + p.phone : ''),
                                    name: p.name,
                                    hospital_no: p.hospital_no,
                                    phone: p.phone || '',
                                };
                            })
                        };
                    },
                    cache: true,
                },
                templateResult: function (p) {
                    if (p.loading || !p.name) return p.text;
                    return $('<div class="d-flex flex-column py-1">' +
                        '<span class="fw-semibold">' + p.name + '</span>' +
                        '<small class="text-muted">' +
                            '<i class="ti tabler-id-badge me-1"></i>' + p.hospital_no +
                            (p.phone ? ' &nbsp;|&nbsp; <i class="ti tabler-phone me-1"></i>' + p.phone : '') +
                        '</small></div>');
                },
                templateSelection: function (p) {
                    return p.name ? p.name + ' (' + p.hospital_no + ')' : p.text;
                },
            }).on('change', function () {
                const cmp = getDrugComponent();
                if (cmp) cmp.call('setNewRequestPatient', $(this).val() || null);
            });
        }

        // ── modal lifecycle ───────────────────────────────────────────────────
        const modal = document.getElementById('newDrugRequestModal');
        if (modal) {
            modal.addEventListener('shown.bs.modal', function () {
                initNewPatientSelect2();
            });
            modal.addEventListener('hidden.bs.modal', function () {
                const $sel = $('#new-drug-patient-select');
                if ($sel.hasClass('select2-hidden-accessible')) $sel.val(null).trigger('change');
            });
        }

        // ── global Livewire events ────────────────────────────────────────────
        Livewire.on('filtersReset', () => {
            $('#patient-select-idx').val(null).trigger('change');
        });
        Livewire.on('new-drug-request-saved', () => {
            $('#newDrugRequestModal').modal('hide');
            Swal.fire({ title: 'Success!', text: 'Drug request submitted successfully.', icon: 'success', timer: 2000, showConfirmButton: false });
        });

        // ── confirm delete ────────────────────────────────────────────────────
        $(document).on('click', '.confirm-delete-idx', function (e) {
            e.preventDefault();
            const form = $(this).closest('.delete-form-idx');
            Swal.fire({ title: 'Are you sure?', text: "You won't be able to revert this!", icon: 'warning', showCancelButton: true, confirmButtonText: 'Yes, delete it!', customClass: { confirmButton: 'btn btn-danger me-1', cancelButton: 'btn btn-label-secondary' }, buttonsStyling: false })
                .then(r => { if (r.isConfirmed) form.submit(); });
        });

        initPatientSelect2();
    });
    </script>
    @endpush

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">All Pharmacy Requests</h5>
        </div>
        <div class="table-responsive text-nowrap">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th width="50px"></th>
                        <th>Ref / Patient</th>
                        <th>Medication</th>
                        <th>Qty</th>
                        <th>Dosage</th>
                        <th>Status</th>
                        <th>Requested By</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody class="table-border-bottom-0">
                    @php $lastRef = null; @endphp
                    @forelse($drugRequests as $request)
                        @if($lastRef !== $request->bill_ref)
                        <tr class="table-light">
                            <td>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" 
                                        wire:click="toggleAll('{{ $request->bill_ref }}')"
                                        @php
                                            $ids = \App\Models\DrugRequest::where('bill_ref', $request->bill_ref)->pluck('id')->toArray();
                                            $selectedInGroup = array_intersect($ids, $selectedRequests);
                                        @endphp
                                        @if(count($selectedInGroup) == count($ids)) checked @endif
                                    >
                                </div>
                            </td>
                            <td colspan="7">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span>
                                        <i class="icon-base ti tabler-hash icon-xs me-1"></i>
                                        <span class="fw-bold">Ref: {{ $request->bill_ref }}</span>
                                        <span class="text-muted ms-2">{{ $request->created_at->format('d M Y H:i') }}</span>
                                    </span>
                                    <div class="d-flex gap-2">
                                        @php
                                            $idsInRef = \App\Models\DrugRequest::where('bill_ref', $request->bill_ref)->pluck('id')->toArray();
                                            $currentSelection = array_intersect($selectedRequests, $idsInRef);
                                            $idString = implode(',', $currentSelection ?: $idsInRef);
                                        @endphp
                                        <a href="{{ route('app.drug-requests.print', $request->id) }}?by_ref=1&items={{ $idString }}" target="_blank" class="btn btn-sm btn-label-primary">
                                            <i class="icon-base ti tabler-printer icon-xs me-1"></i> Print Selected
                                        </a>
                                        <a href="javascript:void(0)" 
                                            class="btn btn-sm btn-label-info"
                                            data-bs-toggle="modal" 
                                            data-bs-target="#global-modal" 
                                            data-url="{{ route('app.drug-requests.show', $request->id) }}?by_ref=1&items={{ $idString }}">
                                            <i class="icon-base ti tabler-eye icon-xs me-1"></i> View Selected
                                        </a>
                                        <a href="javascript:void(0)" 
                                            class="btn btn-sm btn-label-success"
                                            data-bs-toggle="modal" 
                                            data-bs-target="#global-modal" 
                                            data-url="{{ route('app.drug-requests.fill', $request->id) }}?by_ref=1&items={{ $idString }}">
                                            <i class="icon-base ti tabler-pill icon-xs me-1"></i> Fill Selected
                                        </a>
                                        <form action="{{ route('app.drug-requests.destroy', $request->id) }}" method="POST" class="delete-form-idx d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="bulk_ids" value="{{ $idString }}">
                                            <button type="button" class="btn btn-sm btn-label-danger confirm-delete-idx">
                                                <i class="icon-base ti tabler-trash icon-xs me-1"></i> Delete Selected
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        @php $lastRef = $request->bill_ref; @endphp
                        @endif
                        <tr>
                            <td>
                                <div class="form-check ms-3">
                                    <input class="form-check-input" type="checkbox" value="{{ $request->id }}" wire:model.live="selectedRequests">
                                </div>
                            </td>
                            <td>
                                <span class="text-muted me-2">└</span>
                                <a href="{{ route('app.patients.show', $request->patient_id) }}" class="fw-medium text-primary">
                                    {{ $request->patient->user->FullName() }}
                                </a>
                            </td>
                            <td>
                                @if($request->generic)
                                    {{ $request->generic->name }}
                                @elseif($request->drug)
                                    {{ $request->drug->name }}
                                @else
                                    N/A
                                @endif
                                @if($request->drug && $request->generic)
                                    <br><small class="text-muted">Brand: {{ $request->drug->name }}</small>
                                @endif
                            </td>
                            <td>{{ $request->quantity }}</td>
                            <td>{{ $request->dosage }} {{ $request->frequency }}</td>
                            <td>
                                <span class="badge bg-label-{{ in_array($request->status, ['packaged', 'done']) ? 'secondary' : ($request->status == 'cancelled' ? 'danger' : ($request->status == 'pending' || $request->status == 'partially_fulfilled' ? 'warning' : 'success')) }}">
                                    {{ ucfirst($request->status) }}
                                </span>
                            </td>
                            <td>{{ $request->user->firstname }} {{ $request->user->lastname }}</td>
                            <td>
                                <div class="dropdown">
                                    <button type="button" class="btn p-0 dropdown-toggle hide-arrow" data-bs-toggle="dropdown">
                                        <i class="icon-base ti tabler-dots-vertical icon-md"></i>
                                    </button>
                                    <div class="dropdown-menu dropdown-menu-end">
                                        @if($request->status === 'pending')
                                        <a href="{{ route('app.drug-requests.fill', $request->id) }}" class="dropdown-item">
                                            <i class="ti tabler-pill icon-xs me-2"></i> Fill Prescription
                                        </a>
                                        @elseif($request->status === 'packaged')
                                        <a href="{{ route('app.drug-requests.collect', $request->id) }}" class="dropdown-item text-success">
                                            <i class="ti tabler-check icon-xs me-2"></i> Mark as Collected
                                        </a>
                                        @endif
                                        <form action="{{ route('app.drug-requests.destroy', $request->id) }}" method="POST" class="delete-form-idx">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button" class="dropdown-item text-danger confirm-delete-idx">
                                                <i class="icon-base ti tabler-trash icon-xs me-2"></i> Delete Item
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-5">No pharmacy requests found.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer px-3 py-2">
            {{ $drugRequests->links() }}
        </div>
    </div>

    <!-- New Drug Request Modal -->
    <div class="modal fade" id="newDrugRequestModal" tabindex="-1" aria-hidden="true" wire:ignore.self>
        <div class="modal-dialog modal-dialog-centered modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="ti tabler-plus me-2"></i> New Drug Request</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <!-- Patient Search -->
                    <div class="mb-4" wire:ignore>
                        <label class="form-label fw-semibold">Select Patient <span class="text-danger">*</span></label>
                        <select id="new-drug-patient-select" class="form-select" style="width:100%">
                            <option value=""></option>
                        </select>
                        @error('newRequestPatientId') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>

                    <!-- Drug Rows -->
                    @foreach($newRows as $index => $row)
                    <div class="card mb-3 border border-label-primary">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="mb-0">Drug #{{ $index + 1 }}</h6>
                                @if(count($newRows) > 1)
                                <button type="button" class="btn btn-sm btn-label-danger" wire:click="removeNewRow({{ $index }})">
                                    <i class="ti tabler-trash icon-xs me-1"></i> Remove
                                </button>
                                @endif
                            </div>
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label">Drug (Generic) <span class="text-danger">*</span></label>
                                    <input type="hidden"
                                           wire:model="newRows.{{ $index }}.generic_id"
                                           id="drq_generic_id_{{ $index }}">
                                    <div wire:ignore
                                         x-data="{
                                            open: false,
                                            search: '',
                                            selected: '',
                                            items: {{ $drugGenerics->map(fn($g) => ['id' => $g->id, 'label' => $g->name])->values()->toJson() }},
                                            get filtered() {
                                                if (!this.search) return this.items;
                                                const q = this.search.toLowerCase();
                                                return this.items.filter(i => i.label.toLowerCase().includes(q));
                                            },
                                            pick(item) {
                                                this.selected = item.label;
                                                this.search   = item.label;
                                                this.open     = false;
                                                const el = document.getElementById('drq_generic_id_{{ $index }}');
                                                el.value = item.id;
                                                el.dispatchEvent(new Event('input'));
                                            },
                                            clear() {
                                                this.selected = '';
                                                this.search   = '';
                                                const el = document.getElementById('drq_generic_id_{{ $index }}');
                                                el.value = '';
                                                el.dispatchEvent(new Event('input'));
                                            }
                                         }"
                                         x-on:click.outside="open = false"
                                         style="position:relative;">
                                        <div class="input-group">
                                            <input type="text"
                                                   class="form-control"
                                                   placeholder="Type to search drug..."
                                                   x-model="search"
                                                   x-on:focus="open = true"
                                                   x-on:input="open = true"
                                                   autocomplete="off">
                                            <button type="button" class="btn btn-outline-secondary"
                                                    x-show="selected" x-on:click="clear()" tabindex="-1">
                                                <i class="ti tabler-x" style="font-size:12px;"></i>
                                            </button>
                                        </div>
                                        <div x-show="open && filtered.length > 0"
                                             style="position:absolute;z-index:9999;width:100%;max-height:220px;overflow-y:auto;background:#fff;border:1px solid #d9dee3;border-radius:0 0 6px 6px;box-shadow:0 4px 12px rgba(0,0,0,.1);">
                                            <template x-for="item in filtered" :key="item.id">
                                                <div x-text="item.label"
                                                     x-on:click="pick(item)"
                                                     style="padding:8px 12px;cursor:pointer;"
                                                     x-on:mouseenter="$el.style.background='#f5f5f9'"
                                                     x-on:mouseleave="$el.style.background='#fff'">
                                                </div>
                                            </template>
                                        </div>
                                        <div x-show="open && filtered.length === 0 && search.length > 0"
                                             style="position:absolute;z-index:9999;width:100%;background:#fff;border:1px solid #d9dee3;border-radius:0 0 6px 6px;padding:8px 12px;color:#a1acb8;">
                                            No drugs found.
                                        </div>
                                    </div>
                                    @error("newRows.$index.generic_id") <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Qty <span class="text-danger">*</span></label>
                                    <input type="number" wire:model="newRows.{{ $index }}.quantity" class="form-control" min="1">
                                    @error("newRows.$index.quantity") <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Dosage <span class="text-danger">*</span></label>
                                    <input type="text" wire:model="newRows.{{ $index }}.dosage" class="form-control" placeholder="e.g. 500mg">
                                    @error("newRows.$index.dosage") <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Frequency <span class="text-danger">*</span></label>
                                    <select wire:model="newRows.{{ $index }}.frequency" class="form-select">
                                        <option value="">-- Select --</option>
                                        <option value="Once daily">Once daily</option>
                                        <option value="Twice daily">Twice daily</option>
                                        <option value="Three times daily">Three times daily</option>
                                        <option value="Four times daily">Four times daily</option>
                                        <option value="Every 6 hours">Every 6 hours</option>
                                        <option value="Every 8 hours">Every 8 hours</option>
                                        <option value="Every 12 hours">Every 12 hours</option>
                                        <option value="As needed">As needed (PRN)</option>
                                        <option value="At bedtime">At bedtime</option>
                                        <option value="Stat">Stat (immediately)</option>
                                    </select>
                                    @error("newRows.$index.frequency") <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Duration <span class="text-danger">*</span></label>
                                    <input type="number" wire:model="newRows.{{ $index }}.duration" class="form-control" min="1" placeholder="e.g. 7">
                                    @error("newRows.$index.duration") <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Unit</label>
                                    <select wire:model="newRows.{{ $index }}.duration_unit" class="form-select">
                                        <option value="days">Days</option>
                                        <option value="weeks">Weeks</option>
                                        <option value="months">Months</option>
                                    </select>
                                </div>
                                <div class="col-md-8">
                                    <label class="form-label">Notes / Instructions</label>
                                    <input type="text" wire:model="newRows.{{ $index }}.notes" class="form-control" placeholder="e.g. Take after meals">
                                </div>
                            </div>
                        </div>
                    </div>
                    @endforeach

                    <button type="button" class="btn btn-label-primary btn-sm" wire:click="addNewRow">
                        <i class="ti tabler-plus icon-xs me-1"></i> Add Another Drug
                    </button>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" wire:click="submitNewRequest" wire:loading.attr="disabled">
                        <span wire:loading wire:target="submitNewRequest" class="spinner-border spinner-border-sm me-1"></span>
                        Submit Request
                    </button>
                </div>
            </div>
        </div>
    </div>


</div>

