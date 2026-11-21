<div class="modal-header">
    <div>
        <h5 class="modal-title mb-0">Admission History</h5>
        <small class="text-muted">{{ $admission->patient->user->FullName() }} · {{ $admission->patient->hospital_no }}</small>
    </div>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Admitted</th>
                    <th>Discharged</th>
                    <th>Ward / Bed</th>
                    <th>Consultant</th>
                    <th>Outcome</th>
                    <th class="text-end">Days</th>
                    <th class="text-end">Outstanding</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $row)
                    <tr class="{{ $row->id === $admission->id ? 'table-active' : '' }}">
                        <td>
                            <div class="fw-medium">{{ $row->admitted_at?->format('d M Y') }}</div>
                            <small class="text-muted">{{ $row->admission_no }}</small>
                        </td>
                        <td>{{ $row->discharged_at?->format('d M Y H:i') ?? '—' }}</td>
                        <td>{{ $row->ward?->name ?? '—' }} {{ $row->bed ? '/ ' . $row->bed->name : '' }}</td>
                        <td>{{ $row->consultant?->FullName() ?? '—' }}</td>
                        <td>
                            @if($row->status === \App\Models\Admission::STATUS_ADMITTED)
                                <span class="badge bg-label-primary">Inpatient</span>
                            @elseif($row->outcome)
                                <span class="badge bg-label-secondary">{{ \App\Models\Admission::OUTCOMES[$row->outcome] ?? ucfirst($row->outcome) }}</span>
                            @else
                                <span class="badge bg-label-secondary">Discharged</span>
                            @endif
                        </td>
                        <td class="text-end">{{ $row->lengthOfStay() }}</td>
                        <td class="text-end">₦{{ number_format($row->outstandingBalance(), 2) }}</td>
                        <td class="text-end">
                            <a href="{{ route('app.admissions.show', $row->id) }}" class="btn btn-sm btn-icon btn-label-primary" title="Open">
                                <i class="ti tabler-external-link"></i>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">No admission history for this patient.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="modal-footer">
    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Close</button>
</div>
