@php($requestRows = $requests ?? collect())

<div class="table-responsive">
    <table class="table table-hover border-top align-middle">
        <thead>
            <tr>
                <th>Date Admitted</th>
                <th>Patient</th>
                <th>Ward</th>
                <th>Bed</th>
                <th>Reason</th>
                <th>Requested By</th>
                <th class="text-end">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($requestRows as $row)
                <tr>
                    <td>{{ $row->admitted_at?->format('d M Y H:i') ?? '—' }}</td>
                    <td>
                        <div class="fw-medium">{{ $row->patient?->user?->FullName() ?? 'Unknown patient' }}</div>
                        <small class="text-muted">{{ $row->patient?->hospital_no }}</small>
                    </td>
                    <td>{{ $row->ward?->name ?? '—' }}</td>
                    <td>
                        @if($row->bed)
                            {{ $row->bed->name }}
                        @else
                            <span class="badge bg-label-warning">Unassigned</span>
                        @endif
                    </td>
                    <td class="text-truncate" style="max-width: 220px;">{{ $row->reason ?: '—' }}</td>
                    <td>{{ $row->created_at?->format('d M Y H:i') }}</td>
                    <td class="text-end">
                        <a href="{{ route('app.admissions.show', $row->id) }}" class="btn btn-sm btn-label-primary">
                            <i class="ti tabler-external-link me-1"></i> Open
                        </a>
                        <a href="#" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#global-modal"
                           data-url="{{ route('app.admissions.assign-bed.form', $row->id) }}">
                            <i class="ti tabler-bed me-1"></i> {{ $row->bed ? 'Change Bed' : 'Assign Bed' }}
                        </a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center text-muted py-5">No pending admission requests.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
