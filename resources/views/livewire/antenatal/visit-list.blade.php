<div>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="mb-0">Antenatal Visits</h6>
        @can('create-antenatal')
            @if($enrollment->is_active)
                <a href="{{ route('app.antenatal-enrollments.visits.create', $enrollment) }}" class="btn btn-sm btn-primary">
                    <i class="ti tabler-plus me-1"></i> Record visit
                </a>
            @endif
        @endcan
    </div>

    <div class="table-responsive">
        <table class="table table-sm table-hover mb-0">
            <thead>
                <tr>
                    <th>Visit</th>
                    <th>Date</th>
                    <th>Findings</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($visits as $visit)
                    <tr wire:key="visit-{{ $visit->id }}">
                        <td>#{{ $visit->visit_no }}</td>
                        <td>{{ $visit->visit_date?->format('M d, Y h:i A') }}</td>
                        <td>
                            <small class="text-muted d-block">BP {{ $visit->systolic ?? '—' }}/{{ $visit->diastolic ?? '—' }}</small>
                            <small class="text-muted d-block">FHR {{ $visit->fetal_heart_rate ?? '—' }}</small>
                        </td>
                        <td>
                            <span class="badge {{ $visit->status === \App\Models\AntenatalVisit::STATUS_COMPLETED ? 'bg-label-success' : 'bg-label-warning' }}">
                                {{ ucfirst($visit->status) }}
                            </span>
                        </td>
                        <td>
                            <div class="d-flex gap-1">
                                <a href="{{ route('app.antenatal-enrollments.visits.show', ['visit' => $visit]) }}" class="btn btn-sm btn-label-primary">View</a>
                                @can('update-antenatal')
                                    @if($visit->status === \App\Models\AntenatalVisit::STATUS_DRAFT)
                                        <a href="{{ route('app.antenatal-enrollments.visits.edit', ['visit' => $visit]) }}" class="btn btn-sm btn-label-warning">Continue</a>
                                    @endif
                                @endcan
                                @can('delete-antenatal')
                                    <button type="button" class="btn btn-sm btn-label-danger"
                                            wire:click="deleteVisit({{ $visit->id }})"
                                            wire:confirm="Delete visit #{{ $visit->visit_no }}?">Delete</button>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">No visits recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
