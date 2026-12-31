<div>
    <div class="card mb-4">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label class="form-label" for="dr-search">Search</label>
                    <input type="text" id="dr-search" wire:model.live.debounce.400ms="search"
                           class="form-control" placeholder="Patient, hospital no, complaint or diagnosis...">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="dr-per-page">Per Page</label>
                    <select id="dr-per-page" wire:model.live="perPage" class="form-select">
                        <option value="10">10</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                </div>
                <div class="col-md-4 text-end">
                    <button type="button" wire:click="$refresh" class="btn btn-sm btn-primary me-1">
                        <i class="icon-base ti tabler-refresh"></i>
                    </button>
                    @if($search !== '')
                        <button type="button" wire:click="$set('search', '')" class="btn btn-sm btn-label-secondary">
                            <i class="icon-base ti tabler-x"></i> Clear
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive text-nowrap">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th class="dt-orderable-asc dt-orderable-desc {{ $sortBy === 'patient_name' ? 'dt-ordering-' . $sortDirection : '' }}">
                            <span class="dt-column-title" role="button" wire:click="setSortBy('patient_name')">Patient</span>
                            <span class="dt-column-order"></span>
                        </th>
                        <th class="dt-orderable-asc dt-orderable-desc {{ $sortBy === 'visit_date' ? 'dt-ordering-' . $sortDirection : '' }}">
                            <span class="dt-column-title" role="button" wire:click="setSortBy('visit_date')">Visit Date</span>
                            <span class="dt-column-order"></span>
                        </th>
                        <th>Chief Complaint</th>
                        <th>Diagnosis</th>
                        <th class="dt-orderable-asc dt-orderable-desc {{ $sortBy === 'provider' ? 'dt-ordering-' . $sortDirection : '' }}">
                            <span class="dt-column-title" role="button" wire:click="setSortBy('provider')">Provider</span>
                            <span class="dt-column-order"></span>
                        </th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody class="table-border-bottom-0">
                    @forelse($rows as $record)
                        <tr>
                            <td>
                                <a href="{{ route('app.patients.show', $record->patient_id) }}" class="text-primary">
                                    {{ $record->patient?->user?->firstname }} {{ $record->patient?->user?->lastname }}
                                </a>
                                @if($record->patient?->hospital_no)
                                    <div class="text-muted small">{{ $record->patient->hospital_no }}</div>
                                @endif
                            </td>
                            <td>{{ $record->visit_date?->format('M d, Y') }}</td>
                            <td>{{ \Illuminate\Support\Str::limit(strip_tags((string) $record->chief_complaint), 40) }}</td>
                            <td>{{ \Illuminate\Support\Str::limit(strip_tags((string) $record->diagnosis), 40) }}</td>
                            <td>{{ $record->user?->name ?? 'N/A' }}</td>
                            <td>
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-icon btn-text-secondary rounded-pill" data-bs-toggle="dropdown">
                                        <i class="ti tabler-dots-vertical"></i>
                                    </button>
                                    <div class="dropdown-menu">
                                        <a class="dropdown-item" href="{{ route('app.dental.show', $record->id) }}">
                                            <i class="ti tabler-eye me-2"></i>View
                                        </a>
                                        <a class="dropdown-item" href="{{ route('app.dental.edit', $record->id) }}">
                                            <i class="ti tabler-edit me-2"></i>Edit
                                        </a>
                                        <form action="{{ route('app.dental.destroy', $record->id) }}" method="POST" style="display:inline;">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="dropdown-item text-danger" onclick="return confirm('Are you sure? This action cannot be undone.')">
                                                <i class="ti tabler-trash me-2"></i>Delete
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4">
                                <i class="ti tabler-info-circle me-1"></i>
                                No dental records found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($rows->hasPages() || $rows->total() > 0)
            <div class="card-footer d-flex justify-content-between align-items-center">
                <small class="text-muted">
                    Showing {{ $rows->firstItem() ?? 0 }} to {{ $rows->lastItem() ?? 0 }} of {{ $rows->total() }} entries
                </small>
                {{ $rows->links() }}
            </div>
        @endif
    </div>
</div>
