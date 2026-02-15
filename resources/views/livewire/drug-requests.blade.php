<div>
    <div class="card mb-4">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-md-4" wire:ignore>
                    <label class="form-label">Search Patient</label>
                    <select id="patient-select-idx" class="form-select select2" data-placeholder="Select a patient">
                        <option value=""></option>
                        @foreach($patients as $patient)
                        <option value="{{ $patient->id }}">{{ $patient->user->FullName() }} ({{ $patient->hospital_no }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Status</label>
                    <select wire:model.live="status" class="form-select">
                        <option value="">All Status</option>
                        <option value="pending">Pending</option>
                        <option value="dispensed">Dispensed</option>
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

    @push('scripts')
    <script>
        (function() {
            function initializeDrugComponent() {
                if (typeof jQuery === 'undefined' || typeof Livewire === 'undefined') {
                    setTimeout(initializeDrugComponent, 50);
                    return;
                }

                initIdxSelect2();

                Livewire.on('filtersReset', () => {
                    $('#patient-select-idx').val(null).trigger('change');
                });
            }

            function initIdxSelect2() {
                if (typeof jQuery !== 'undefined' && $('#patient-select-idx').length) {
                    $('#patient-select-idx').select2({
                        placeholder: 'Search Patient...',
                        allowClear: true,
                        width: '100%'
                    }).on('change', function (e) {
                        @this.set('patientId', $(this).val());
                    });
                }
            }

            // Initialize on load
            initializeDrugComponent();

            // Re-initialize on Livewire navigation
            document.addEventListener('livewire:navigated', function() {
                if (typeof jQuery !== 'undefined') {
                    initIdxSelect2();
                }
            });
        })();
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
                                <span class="badge bg-label-{{ $request->status == 'dispensed' ? 'success' : ($request->status == 'cancelled' ? 'danger' : 'warning') }}">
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

    @push('scripts')
    <script>
        $(document).on('click', '.confirm-delete-idx', function(e) {
            e.preventDefault();
            let form = $(this).closest('.delete-form-idx');
            Swal.fire({
                title: 'Are you sure?',
                text: "You won't be able to revert this!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, delete it!',
                customClass: {
                    confirmButton: 'btn btn-danger me-1',
                    cancelButton: 'btn btn-label-secondary'
                },
                buttonsStyling: false
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        });
    </script>
    @endpush
</div>
