<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">Radiology Requests</h5>
        <button type="button"
            class="btn btn-sm btn-primary"
            data-bs-toggle="modal"
            data-bs-target="#global-modal"
            data-url="{{ route('app.radiology-requests.create', $patient->id) }}">
            <i class="icon-base ti tabler-plus icon-md"></i> New Radiology Request
        </button>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover border-top">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Test</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Requested By</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $radiologyRequests = \App\Models\RadiologyRequest::where('patient_id', $patient->id)->latest()->get();
                    @endphp
                    @forelse($radiologyRequests as $request)
                    <tr>
                        <td>{{ $request->created_at->format('d M Y H:i') }}</td>
                        <td>{{ $request->test->name }}</td>
                        <td>
                            <span class="badge bg-label-{{ $request->priority == 'Emergency' ? 'danger' : ($request->priority == 'Urgent' ? 'warning' : 'primary') }}">
                                {{ $request->priority }}
                            </span>
                        </td>
                        <td>
                            <span class="badge bg-label-{{ $request->status == 'Completed' ? 'success' : ($request->status == 'Processing' ? 'info' : 'secondary') }}">
                                {{ $request->status }}
                            </span>
                        </td>
                        <td>{{ $request->user ? $request->user->firstname . ' ' . $request->user->lastname : 'System' }}</td>
                        <td>
                            <div class="d-inline-block">
                                <a href="javascript:;" class="btn btn-sm btn-icon dropdown-toggle hide-arrow" data-bs-toggle="dropdown">
                                    <i class="icon-base ti tabler-dots-vertical icon-md"></i>
                                </a>
                                <div class="dropdown-menu dropdown-menu-end m-0">
                                    <a href="{{ route('app.radiology-requests.show', $request->id) }}" class="dropdown-item">
                                        <i class="icon-base ti tabler-eye icon-xs me-2"></i> View
                                    </a>
                                    <a href="{{ route('app.radiology-requests.edit', $request->id) }}" class="dropdown-item">
                                        <i class="icon-base ti tabler-edit icon-xs me-2"></i> Edit
                                    </a>
                                    <form action="{{ route('app.radiology-requests.destroy', $request->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this request?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="dropdown-item text-danger">
                                            <i class="icon-base ti tabler-trash icon-xs me-2"></i> Delete
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-5">No radiology requests found.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
