<div class="modal-header border-bottom">
    <h5 class="modal-title">Request Details @if($siblings->count() > 1) (Group: {{ $consumableRequest->bill_ref }}) @endif</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body p-4">
    <div class="row g-4">
        <div class="col-sm-6">
            <label class="text-muted small text-uppercase fw-medium">Patient</label>
            <p class="fw-bold fs-5 mb-1 text-primary">{{ $consumableRequest->patient->user->FullName() }}</p>
            <small class="text-muted">Hosp. No: {{ $consumableRequest->patient->hospital_no }}</small>
        </div>
        <div class="col-sm-6 text-sm-end">
            <label class="text-muted small text-uppercase fw-medium">Reference / Date</label>
            <div class="mb-1">
                <span class="fw-bold text-dark">#{{ $consumableRequest->bill_ref }}</span>
            </div>
            <small class="text-muted">{{ $consumableRequest->created_at->format('d M Y, H:i') }}</small>
        </div>
        
        <div class="col-12">
            <hr class="my-0">
        </div>

        @php 
            $requestsToDisplay = $siblings->count() > 0 ? $siblings : collect([$consumableRequest]);
        @endphp

        <div class="col-12">
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead class="bg-light">
                        <tr>
                            <th>Item</th>
                            <th>Qty</th>
                            <th>Category</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($requestsToDisplay as $item)
                        <tr>
                            <td>
                                <span class="fw-bold">{{ $item->consumable->name }}</span>
                                @if($item->notes)
                                    <div class="mt-1 small text-info">
                                        <i class="ti tabler-info-circle icon-xs me-1"></i> {{ $item->notes }}
                                    </div>
                                @endif
                            </td>
                            <td>{{ $item->quantity }}</td>
                            <td>{{ $item->consumable->category->name }}</td>
                            <td>
                                <span class="badge bg-label-{{ $item->status == 'done' ? 'success' : ($item->status == 'packaged' ? 'info' : ($item->status == 'cancelled' ? 'danger' : 'warning')) }}">
                                    {{ ucfirst($item->status) }}
                                </span>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="col-12">
            <div class="card bg-label-primary border-0">
                <div class="card-body p-3">
                    <label class="text-muted small text-uppercase fw-medium d-block mb-2">Requested By</label>
                    <p class="mb-0">{{ $consumableRequest->user->firstname }} {{ $consumableRequest->user->lastname }}</p>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="modal-footer border-top p-4">
    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Close</button>
    <a href="{{ route('app.consumable-requests.print', $consumableRequest->id) }}?by_ref=1" target="_blank" class="btn btn-primary">
        <i class="ti tabler-printer me-1"></i> Print Request
    </a>
</div>
