<div class="position-relative" wire:loading.class="opacity-50" style="transition:opacity .15s ease">
    <div wire:loading class="position-absolute top-50 start-50 translate-middle" style="z-index:20">
        <div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading…</span></div>
    </div>
    <!-- Header -->
    <div class="d-flex justify-content-end align-items-center mb-4">
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newConsumableModal">
            <i class="ti tabler-plus me-1"></i> New Consumable Request
        </button>
    </div>

    <div class="card">
        <div class="card-header border-bottom">
            <div class="d-flex justify-content-between align-items-center row pb-2 gap-3 gap-md-0">
                <div class="col-md-4">
                    <input wire:model.live.debounce.400ms="search" type="text" class="form-control" placeholder="Search patient, consumable or ref...">
                </div>
                <div class="col-md-3">
                    <select wire:model.live="status" class="form-select">
                        <option value="">All Status</option>
                        <option value="pending">Pending</option>
                        <option value="packaged">Packaged</option>
                        <option value="done">Done</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <select wire:model.live="perPage" class="form-select" aria-label="Rows per page">
                        <option value="10">10 / page</option>
                        <option value="20">20 / page</option>
                        <option value="50">50 / page</option>
                        <option value="100">100 / page</option>
                    </select>
                </div>
                <div class="col-md-2 text-md-end">
                    @if($search !== '' || $status !== '')
                        <button type="button" wire:click="$set('search', ''); $set('status', '')" class="btn btn-sm btn-label-secondary">
                            <i class="ti tabler-x me-1"></i> Clear
                        </button>
                    @endif
                </div>
            </div>
        </div>
        <div class="card-datatable table-responsive">
            <table class="table table-hover border-top">
                <thead>
                    <tr>
                        <th class="dt-orderable-asc dt-orderable-desc {{ $sortBy === 'created_at' ? 'dt-ordering-' . $sortDirection : '' }}">
                            <span class="dt-column-title" role="button" wire:click="setSortBy('created_at')">Date</span>
                            <span class="dt-column-order"></span>
                        </th>
                        <th class="dt-orderable-asc dt-orderable-desc {{ $sortBy === 'patient_name' ? 'dt-ordering-' . $sortDirection : '' }}">
                            <span class="dt-column-title" role="button" wire:click="setSortBy('patient_name')">Patient</span>
                            <span class="dt-column-order"></span>
                        </th>
                        <th class="dt-orderable-asc dt-orderable-desc {{ $sortBy === 'consumable_name' ? 'dt-ordering-' . $sortDirection : '' }}">
                            <span class="dt-column-title" role="button" wire:click="setSortBy('consumable_name')">Consumable</span>
                            <span class="dt-column-order"></span>
                        </th>
                        <th>Qty</th>
                        <th>Status</th>
                        <th class="dt-orderable-asc dt-orderable-desc {{ $sortBy === 'requested_by' ? 'dt-ordering-' . $sortDirection : '' }}">
                            <span class="dt-column-title" role="button" wire:click="setSortBy('requested_by')">Requested By</span>
                            <span class="dt-column-order"></span>
                        </th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($requests as $request)
                    <tr>
                        <td>{{ $request->created_at->format('d M Y H:i') }}</td>
                        <td>
                            <a href="{{ route('app.patients.show', $request->patient_id) }}" class="fw-semibold text-primary">
                                {{ $request->patient?->user?->firstname }} {{ $request->patient?->user?->lastname }}
                            </a>
                            <div><small class="text-muted">{{ $request->patient?->hospital_no }}</small></div>
                        </td>
                        <td>{{ $request->consumable?->name ?? '—' }}</td>
                        <td>{{ $request->quantity }}</td>
                        <td>
                            <span class="badge bg-label-{{ $request->status == 'done' ? 'success' : ($request->status == 'packaged' ? 'info' : ($request->status == 'cancelled' ? 'danger' : 'warning')) }}">
                                {{ ucfirst($request->status) }}
                            </span>
                        </td>
                        <td>{{ $request->user?->firstname ?? 'System' }}</td>
                        <td>
                            <div class="dropdown">
                                <button type="button" class="btn p-0 dropdown-toggle hide-arrow" data-bs-toggle="dropdown">
                                    <i class="icon-base ti tabler-dots-vertical icon-md"></i>
                                </button>
                                <div class="dropdown-menu dropdown-menu-end">
                                    @if($request->status == 'pending')
                                    <a href="javascript:;" class="dropdown-item text-primary" onclick="openFillModal({{ $request->id }}, '{{ $request->bill_ref }}')">
                                        <i class="icon-base ti tabler-box icon-xs me-2"></i> Package Request
                                    </a>
                                    @endif
                                    @if($request->status == 'packaged')
                                    <form action="{{ route('app.consumable-requests.complete', $request->id) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="dropdown-item text-success">
                                            <i class="icon-base ti tabler-check icon-xs me-2"></i> Mark Done
                                        </button>
                                    </form>
                                    <form action="{{ route('app.consumable-requests.return', $request->id) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="dropdown-item text-warning">
                                            <i class="icon-base ti tabler-arrow-back-up icon-xs me-2"></i> Return to Pending
                                        </button>
                                    </form>
                                    @endif
                                    @if(in_array($request->status, ['pending', 'packaged']))
                                    <a href="javascript:;" class="dropdown-item text-danger" onclick="openCancelModal({{ $request->id }})">
                                        <i class="icon-base ti tabler-ban icon-xs me-2"></i> Cancel Request
                                    </a>
                                    @endif
                                    <a href="javascript:;" onclick="openShowModal({{ $request->id }})" class="dropdown-item">
                                        <i class="icon-base ti tabler-eye icon-xs me-2"></i> View Details
                                    </a>
                                </div>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-5">No requests found.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div class="text-muted small">
                Showing {{ $requests->firstItem() ?? 0 }} to {{ $requests->lastItem() ?? 0 }} of {{ $requests->total() }} entries
            </div>
            {{ $requests->links() }}
        </div>
    </div>

    <!-- New Consumable Request Modal -->
    <div class="modal fade" id="newConsumableModal" tabindex="-1" aria-hidden="true" wire:ignore.self>
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="ti tabler-plus me-2"></i> New Consumable Request</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <!-- Patient Search -->
                    <div class="mb-4" wire:ignore>
                        <label class="form-label fw-semibold">Select Patient <span class="text-danger">*</span></label>
                        <select id="consumable-patient-select" style="width:100%">
                            <option value=""></option>
                            @foreach($patients as $patient)
                                <option value="{{ $patient->id }}">{{ $patient->user?->FullName() ?? 'Unknown' }} ({{ $patient->hospital_no }})</option>
                            @endforeach
                        </select>
                        @error('newRequestPatientId') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>

                    <!-- Consumable Rows -->
                    @foreach($newRows as $index => $row)
                    <div class="card mb-3 border border-label-primary">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="mb-0">Item #{{ $index + 1 }}</h6>
                                @if(count($newRows) > 1)
                                <button type="button" class="btn btn-sm btn-label-danger" wire:click="removeNewRow({{ $index }})">
                                    <i class="ti tabler-trash icon-xs me-1"></i> Remove
                                </button>
                                @endif
                            </div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Consumable <span class="text-danger">*</span></label>
                                    <select wire:model="newRows.{{ $index }}.consumable_id" class="form-select">
                                        <option value="">-- Select Consumable --</option>
                                        @foreach($consumables as $consumable)
                                            <option value="{{ $consumable->id }}">{{ $consumable->name }}</option>
                                        @endforeach
                                    </select>
                                    @error("newRows.$index.consumable_id") <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Quantity <span class="text-danger">*</span></label>
                                    <input type="number" wire:model="newRows.{{ $index }}.quantity" class="form-control" min="1" value="1">
                                    @error("newRows.$index.quantity") <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Notes</label>
                                    <input type="text" wire:model="newRows.{{ $index }}.notes" class="form-control" placeholder="Optional...">
                                </div>
                            </div>
                        </div>
                    </div>
                    @endforeach

                    <button type="button" class="btn btn-label-primary btn-sm" wire:click="addNewRow">
                        <i class="ti tabler-plus icon-xs me-1"></i> Add Another Item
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

    @push('scripts')
    <script>
        (function() {
            function initConsumablePatientSelect() {
                if (typeof jQuery === 'undefined') return;
                const $sel = $('#consumable-patient-select');
                if (!$sel.length || $sel.hasClass('select2-hidden-accessible')) return;
                $sel.select2({
                    placeholder: 'Search by name or hospital number...',
                    allowClear: true,
                    width: '100%',
                    dropdownParent: $('#newConsumableModal')
                }).on('change', function() {
                    @this.call('setNewRequestPatient', $(this).val() || null);
                });
            }

            document.getElementById('newConsumableModal').addEventListener('shown.bs.modal', function() {
                initConsumablePatientSelect();
            });

            document.getElementById('newConsumableModal').addEventListener('hidden.bs.modal', function() {
                if (typeof jQuery !== 'undefined') {
                    const $sel = $('#consumable-patient-select');
                    if ($sel.hasClass('select2-hidden-accessible')) $sel.val(null).trigger('change');
                }
                @this.call('setNewRequestPatient', null);
            });

            document.addEventListener('livewire:init', () => {
                Livewire.on('new-request-saved', () => {
                    $('#newConsumableModal').modal('hide');
                    Swal.fire({ title: 'Success!', text: 'Consumable request submitted.', icon: 'success', timer: 2000, showConfirmButton: false });
                });
            });
        })();
    </script>
    @endpush
</div>
