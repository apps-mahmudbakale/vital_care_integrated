<div>
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <input type="text" class="form-control" wire:model.live.debounce.300ms="search"
                   placeholder="Search name, hospital no or enrollment no...">
        </div>
        <div class="col-md-3">
            <select class="form-select" wire:model.live="status">
                <option value="active">Active</option>
                <option value="completed">Completed</option>
                <option value="all">All</option>
            </select>
        </div>
        <div class="col-md-3">
            <select class="form-select" wire:model.live="packageId">
                <option value="">All Packages</option>
                @foreach($packages as $package)
                    <option value="{{ $package->id }}">{{ $package->name }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover border-top">
            <thead>
                <tr>
                    <th>Patient</th>
                    <th>Enrollment No.</th>
                    <th>LMP / EDD</th>
                    <th>Gestational Age</th>
                    <th>Package</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($enrollments as $enrollment)
                    <tr wire:key="enrollment-{{ $enrollment->id }}">
                        <td>
                            <div class="d-flex flex-column">
                                <a href="{{ route('app.antenatal-enrollments.show', $enrollment) }}" class="fw-medium text-heading">
                                    {{ $enrollment->patient?->user?->FullName() ?? 'Unknown patient' }}
                                </a>
                                <small class="text-muted">{{ $enrollment->patient?->hospital_no }}</small>
                            </div>
                        </td>
                        <td><small>{{ $enrollment->enrollment_no }}</small></td>
                        <td>
                            {{ $enrollment->lmp?->format('M d, Y') ?? 'N/A' }}
                            / {{ $enrollment->edd?->format('M d, Y') ?? 'N/A' }}
                        </td>
                        <td>{{ $enrollment->gestational_age }}</td>
                        <td>{{ $enrollment->package?->name ?? 'N/A' }}</td>
                        <td>
                            @if($enrollment->is_active)
                                <span class="badge bg-label-success">Active</span>
                            @else
                                <span class="badge bg-label-secondary">Closed</span>
                            @endif
                        </td>
                        <td>
                            <div class="d-flex gap-1">
                                <a href="{{ route('app.antenatal-enrollments.show', $enrollment) }}" class="btn btn-sm btn-primary">
                                    <i class="ti tabler-eye icon-xs me-1"></i> View
                                </a>
                                @can('update-antenatal')
                                    <a href="{{ route('app.antenatal-enrollments.edit', $enrollment) }}" class="btn btn-sm btn-label-warning">
                                        <i class="ti tabler-edit icon-xs me-1"></i> Edit
                                    </a>
                                    @if($enrollment->is_active)
                                        <button type="button" class="btn btn-sm btn-label-success"
                                                wire:click="completeEnrollment({{ $enrollment->id }})"
                                                wire:confirm="Close this antenatal episode?">
                                            <i class="ti tabler-circle-check icon-xs me-1"></i> Close
                                        </button>
                                    @else
                                        <button type="button" class="btn btn-sm btn-label-info"
                                                wire:click="reopenEnrollment({{ $enrollment->id }})"
                                                wire:confirm="Reopen this antenatal episode?">
                                            <i class="ti tabler-rotate icon-xs me-1"></i> Reopen
                                        </button>
                                    @endif
                                @endcan
                                @can('delete-antenatal')
                                    <button type="button" class="btn btn-sm btn-label-danger"
                                            wire:click="deleteEnrollment({{ $enrollment->id }})"
                                            wire:confirm="Delete this enrollment and all its visits?">
                                        <i class="ti tabler-trash icon-xs"></i>
                                    </button>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-5">No matching enrollments found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $enrollments->links() }}
</div>
