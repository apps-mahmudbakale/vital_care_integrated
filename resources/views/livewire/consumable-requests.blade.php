<div>
    <div class="card">
        <div class="card-header border-bottom">
            <h5 class="card-title mb-3">Consumable Requests</h5>
            <div class="d-flex justify-content-between align-items-center row pb-2 gap-3 gap-md-0">
                <div class="col-md-4 user_role">
                    <input wire:model.live="search" type="text" class="form-control" placeholder="Search Patient or Consumable...">
                </div>
                <div class="col-md-4 user_plan">
                    <select wire:model.live="status" class="form-select text-capitalize">
                        <option value=""> All Status </option>
                        <option value="pending">Pending</option>
                        <option value="dispensed">Dispensed</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                </div>
            </div>
        </div>
        <div class="card-datatable table-responsive">
            <table class="table table-hover border-top">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Patient</th>
                        <th>Consumable</th>
                        <th>Qty</th>
                        <th>Status</th>
                        <th>Requested By</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($requests as $request)
                        <tr>
                            <td>{{ $request->created_at->format('d M Y H:i') }}</td>
                            <td>
                                <div class="d-flex justify-content-start align-items-center user-name">
                                    <div class="d-flex flex-column">
                                        <a href="{{ route('patient.show', $request->patient_id) }}" class="text-body text-truncate">
                                            <span class="fw-semibold">{{ $request->patient->user->firstname }} {{ $request->patient->user->lastname }}</span>
                                        </a>
                                        <small class="text-muted">{{ $request->patient->card_number }}</small>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $request->consumable->name }}</td>
                            <td>{{ $request->quantity }}</td>
                            <td>
                                @if($request->status == 'pending')
                                    <span class="badge bg-label-warning">Pending</span>
                                @elseif($request->status == 'dispensed')
                                    <span class="badge bg-label-success">Dispensed</span>
                                @else
                                    <span class="badge bg-label-danger">Cancelled</span>
                                @endif
                            </td>
                            <td>{{ $request->user->firstname ?? 'System' }}</td>
                            <td>
                                <div class="d-flex align-items-center">
                                    @if($request->status == 'pending')
                                        <a href="javascript:;" class="text-body me-2" onclick="openFillModal({{ $request->id }}, '{{ $request->bill_ref }}')" title="Fill Request">
                                            <i class="ti tabler-box text-primary"></i>
                                        </a>
                                    @endif
                                    <a href="javascript:;" class="text-body" data-bs-toggle="dropdown">
                                        <i class="ti tabler-dots-vertical"></i>
                                    </a>
                                    <div class="dropdown-menu dropdown-menu-end">
                                        <a href="javascript:;" onclick="openShowModal({{ $request->id }})" class="dropdown-item">View Details</a>
                                        <a href="javascript:;" onclick="openPrintModal({{ $request->id }})" class="dropdown-item">Print</a>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4">No requests found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">
            {{ $requests->links() }}
        </div>
    </div>
</div>
