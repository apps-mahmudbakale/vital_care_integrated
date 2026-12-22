<div class="card mb-6">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">Pharmacy Requests (Orders)</h5>
        <button type="button"
            class="btn btn-sm btn-primary"
            data-bs-toggle="modal"
            data-bs-target="#global-modal"
            data-url="{{ route('app.drug-requests.create', $patient->id) }}">
            <i class="icon-base ti tabler-plus icon-md"></i> New Drug Request
        </button>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover border-top">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Drug</th>
                        <th>Qty</th>
                        <th>Dosage</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $drugRequests = \App\Models\DrugRequest::where('patient_id', $patient->id)
                            ->orderBy('created_at', 'desc')
                            ->orderBy('bill_ref')
                            ->get();
                        $lastRef = null;
                    @endphp
                    @forelse($drugRequests as $request)
                        @if($lastRef !== $request->bill_ref)
                        <tr class="table-light">
                            <td></td>
                            <td colspan="5">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span>
                                        <i class="icon-base ti tabler-hash icon-xs me-1"></i>
                                        <span class="fw-bold">Ref: {{ $request->bill_ref }}</span>
                                        <span class="text-muted ms-2">{{ $request->created_at->format('d M Y H:i') }}</span>
                                    </span>
                                    <div class="d-flex gap-2">
                                        @php
                                            $idsInRef = \App\Models\DrugRequest::where('bill_ref', $request->bill_ref)->pluck('id')->toArray();
                                            $idString = implode(',', $idsInRef);
                                        @endphp
                                        <a href="{{ route('app.drug-requests.print', $request->id) }}?by_ref=1&items={{ $idString }}" target="_blank" class="btn btn-xs btn-label-primary">
                                            <i class="icon-base ti tabler-printer icon-xs me-1"></i> Print Group
                                        </a>
                                        <a href="javascript:void(0)"
                                            class="btn btn-xs btn-label-info"
                                            data-bs-toggle="modal"
                                            data-bs-target="#global-modal"
                                            data-url="{{ route('app.drug-requests.show', $request->id) }}?by_ref=1&items={{ $idString }}">
                                            <i class="icon-base ti tabler-eye icon-xs me-1"></i> View Group
                                        </a>
                                        <a href="javascript:void(0)"
                                            class="btn btn-xs btn-label-success"
                                            data-bs-toggle="modal"
                                            data-bs-target="#global-modal"
                                            data-url="{{ route('app.drug-requests.fill', $request->id) }}?by_ref=1&items={{ $idString }}">
                                            <i class="icon-base ti tabler-pill icon-xs me-1"></i> Fill Group
                                        </a>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        @php $lastRef = $request->bill_ref; @endphp
                        @endif
                        <tr>
                            <td>
                                <span class="text-muted ms-3">└</span>
                            </td>
                            <td>
                                @if($request->generic)
                                    {{ $request->generic->name }}
                                @elseif($request->drug)
                                    {{ $request->drug->name }}
                                @else
                                    N/A
                                @endif
                            </td>
                            <td>{{ $request->quantity }}</td>
                            <td>{{ $request->dosage }} {{ $request->frequency }}</td>
                            <td>
                                <span class="badge bg-label-{{ $request->status == 'done' ? 'success' : ($request->status == 'packaged' ? 'info' : ($request->status == 'cancelled' ? 'danger' : 'warning')) }}">
                                    {{ ucfirst($request->status) }}
                                </span>
                            </td>
                            <td>
                                <div class="d-inline-block">
                                    <a href="javascript:;" class="btn btn-sm btn-icon dropdown-toggle hide-arrow" data-bs-toggle="dropdown">
                                        <i class="icon-base ti tabler-dots-vertical icon-md"></i>
                                    </a>
                                    <div class="dropdown-menu dropdown-menu-end m-0">
                                        <form action="{{ route('app.drug-requests.destroy', $request->id) }}" method="POST" class="delete-drug-form">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button" class="dropdown-item text-danger confirm-delete-drug">
                                                <i class="icon-base ti tabler-trash icon-xs me-2"></i> Delete Item
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-5">No pharmacy requests found.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
