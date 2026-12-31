<div>
    @include('livewire.pharmacy.filters')

    <div class="table-responsive text-nowrap">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th class="dt-orderable-asc dt-orderable-desc {{ $sortBy === 'patient_name' ? 'dt-ordering-' . $sortDirection : '' }}">
                        <span class="dt-column-title" role="button" wire:click="setSortBy('patient_name')">Ref / Patient</span>
                        <span class="dt-column-order"></span>
                    </th>
                    <th class="dt-orderable-asc dt-orderable-desc {{ $sortBy === 'medication' ? 'dt-ordering-' . $sortDirection : '' }}">
                        <span class="dt-column-title" role="button" wire:click="setSortBy('medication')">Medication</span>
                        <span class="dt-column-order"></span>
                    </th>
                    <th>Qty</th>
                    <th>Dosage</th>
                    <th>Status</th>
                    <th class="dt-orderable-asc dt-orderable-desc {{ $sortBy === 'requested_by' ? 'dt-ordering-' . $sortDirection : '' }}">
                        <span class="dt-column-title" role="button" wire:click="setSortBy('requested_by')">Packaged By</span>
                        <span class="dt-column-order"></span>
                    </th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody class="table-border-bottom-0">
                @forelse($drugRequests as $request)
                    <tr>
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="avatar avatar-sm me-2">
                                    <span class="avatar-initial rounded-circle bg-label-secondary">
                                        {{ substr(optional($request->patient)->user?->firstname ?? '?', 0, 1) }}{{ substr(optional($request->patient)->user?->lastname ?? '', 0, 1) }}
                                    </span>
                                </div>
                                <div>
                                    <a href="{{ route('app.patients.show', $request->patient_id) }}" class="fw-medium text-primary">
                                        {{ optional(optional($request->patient)->user)->FullName() }}
                                    </a>
                                    <small class="text-muted d-block">#{{ $request->bill_ref }} · {{ $request->updated_at->format('d M Y H:i') }}</small>
                                </div>
                            </div>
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
                                <small class="text-muted d-block">Brand: {{ $request->drug->name }}</small>
                            @endif
                            @if($request->store)
                                <small class="text-muted d-block">{{ $request->store->name }}</small>
                            @endif
                        </td>
                        <td>
                            <span class="fw-medium">{{ $request->quantity }}</span>
                            @if($request->fulfilled_quantity)
                                <small class="text-muted d-block">{{ $request->fulfilled_quantity }} filled</small>
                            @endif
                        </td>
                        <td>
                            <div class="small fw-medium">{{ $request->dosage }}</div>
                            <div class="small text-muted">{{ $request->frequency }} · {{ $request->duration }} {{ $request->duration_unit }}</div>
                        </td>
                        <td>
                            <span class="badge bg-label-secondary">Awaiting Collection</span>
                            @if($request->isPaid())
                                <small class="text-success d-block">Paid</small>
                            @else
                                <small class="text-warning d-block">Unpaid</small>
                            @endif
                        </td>
                        <td>
                            <span class="small">{{ $request->user?->firstname ?? '' }} {{ $request->user?->lastname ?? '' }}</span>
                        </td>
                        <td class="text-end">
                            <div class="dropdown">
                                <button type="button" class="btn p-0 dropdown-toggle hide-arrow" data-bs-toggle="dropdown" data-bs-boundary="viewport" aria-haspopup="true" aria-expanded="false">
                                    <i class="icon-base ti tabler-dots-vertical icon-md"></i>
                                </button>
                                <div class="dropdown-menu dropdown-menu-end">
                                    <a href="javascript:void(0)"
                                       class="dropdown-item"
                                       data-bs-toggle="modal"
                                       data-bs-target="#global-modal"
                                       data-url="{{ route('app.drug-requests.show', $request->id) }}">
                                        <i class="ti tabler-eye icon-xs me-2"></i> View Details
                                    </a>
                                    @if($request->isPaid())
                                    <form action="{{ route('app.drug-requests.collect', $request->id) }}" method="POST" class="collect-form">
                                        @csrf
                                        <button type="submit" class="dropdown-item text-success">
                                            <i class="ti tabler-check icon-xs me-2"></i> Mark as Collected
                                        </button>
                                    </form>
                                    @else
                                    <button type="button" class="dropdown-item text-muted" disabled title="Payment required before collection">
                                        <i class="ti tabler-lock icon-xs me-2"></i> Mark as Collected (Unpaid)
                                    </button>
                                    @endif
                                    <a href="{{ route('app.drug-requests.print', $request->id) }}" target="_blank" class="dropdown-item">
                                        <i class="ti tabler-printer icon-xs me-2"></i> Print Prescription
                                    </a>
                                    <form action="{{ route('app.drug-requests.return', $request->id) }}" method="POST" class="reason-form">
                                        @csrf
                                        <button type="submit" class="dropdown-item text-warning">
                                            <i class="ti tabler-arrow-back-up icon-xs me-2"></i> Return Drug
                                        </button>
                                    </form>
                                    <form action="{{ route('app.drug-requests.cancel', $request->id) }}" method="POST" class="reason-form">
                                        @csrf
                                        <button type="submit" class="dropdown-item text-danger">
                                            <i class="ti tabler-x icon-xs me-2"></i> Cancel Request
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <div class="empty-state">
                                <i class="ti tabler-package"></i>
                                <p class="mb-0">No prescriptions awaiting collection.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 px-4 py-3 border-top">
        <div class="text-muted small">
            Showing {{ $drugRequests->firstItem() ?? 0 }} to {{ $drugRequests->lastItem() ?? 0 }} of {{ $drugRequests->total() }} entries
        </div>
        {{ $drugRequests->links() }}
    </div>
</div>
