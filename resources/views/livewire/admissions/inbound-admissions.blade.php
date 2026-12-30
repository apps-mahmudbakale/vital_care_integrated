<div class="card-body">
    {{-- Filters --}}
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <label class="form-label" for="inbound-search">Search</label>
            <input type="text" id="inbound-search" wire:model.live.debounce.400ms="search"
                   class="form-control" placeholder="Patient name or hospital no...">
        </div>
        <div class="col-md-3">
            <label class="form-label" for="inbound-patient-filter">Filter By Patient</label>
            <select id="inbound-patient-filter" wire:model.live="patient_id" class="form-select">
                <option value="">All Patients</option>
                @foreach($requestPatients as $patient)
                    <option value="{{ $patient->id }}">
                        {{ $patient->user?->FullName() ?? 'Unknown patient' }} — {{ $patient->hospital_no }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="inbound-ward-filter">Filter By Ward</label>
            <select id="inbound-ward-filter" wire:model.live="ward_id" class="form-select">
                <option value="">All Wards</option>
                @foreach($wards as $ward)
                    <option value="{{ $ward->id }}">{{ $ward->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="inbound-per-page">Per Page</label>
            <select id="inbound-per-page" wire:model.live="perPage" class="form-select">
                <option value="10">10</option>
                <option value="25">25</option>
                <option value="50">50</option>
                <option value="100">100</option>
            </select>
        </div>
    </div>

    {{-- Admissions Table --}}
    <div class="table-responsive">
        <table class="table table-hover border-top align-middle">
            <thead>
                <tr>
                    <th class="{{ $sortBy === 'admitted_at' ? 'dt-ordering-' . $sortDirection : '' }}">
                        <span class="dt-column-title" role="button" wire:click="setSortBy('admitted_at')" style="cursor:pointer">
                            Date Admitted
                            @if($sortBy === 'admitted_at')
                                <i class="ti ti-{{ $sortDirection === 'asc' ? 'arrow-up' : 'arrow-down' }}"></i>
                            @endif
                        </span>
                    </th>
                    <th class="{{ $sortBy === 'patient_name' ? 'dt-ordering-' . $sortDirection : '' }}">
                        <span class="dt-column-title" role="button" wire:click="setSortBy('patient_name')" style="cursor:pointer">
                            Patient
                            @if($sortBy === 'patient_name')
                                <i class="ti ti-{{ $sortDirection === 'asc' ? 'arrow-up' : 'arrow-down' }}"></i>
                            @endif
                        </span>
                    </th>
                    <th class="{{ $sortBy === 'ward_name' ? 'dt-ordering-' . $sortDirection : '' }}">
                        <span class="dt-column-title" role="button" wire:click="setSortBy('ward_name')" style="cursor:pointer">
                            Ward
                            @if($sortBy === 'ward_name')
                                <i class="ti ti-{{ $sortDirection === 'asc' ? 'arrow-up' : 'arrow-down' }}"></i>
                            @endif
                        </span>
                    </th>
                    <th>Bed</th>
                    <th>Reason</th>
                    <th class="{{ $sortBy === 'created_at' ? 'dt-ordering-' . $sortDirection : '' }}">
                        <span class="dt-column-title" role="button" wire:click="setSortBy('created_at')" style="cursor:pointer">
                            Requested At
                            @if($sortBy === 'created_at')
                                <i class="ti ti-{{ $sortDirection === 'asc' ? 'arrow-up' : 'arrow-down' }}"></i>
                            @endif
                        </span>
                    </th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($admissions as $row)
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
                        <td class="text-truncate" style="max-width: 220px;">{!! $row->reason ?: '—' !!}</td>
                        <td>{{ $row->created_at?->format('d M Y H:i') }}</td>
                        <td class="text-end">
                            <div class="dropdown">
                                <button type="button"
                                        class="btn btn-sm btn-icon dropdown-toggle hide-arrow"
                                        data-bs-toggle="dropdown"
                                        aria-label="Actions">
                                    <i class="icon-base ti tabler-dots-vertical icon-md"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li>
                                        <a class="dropdown-item" href="{{ route('app.admissions.show', $row->id) }}">
                                            <i class="icon-base ti tabler-external-link icon-xs me-2"></i> Open
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item"
                                           href="#"
                                           data-bs-toggle="modal"
                                           data-bs-target="#global-modal"
                                           data-url="{{ route('app.admissions.assign-bed.form', $row->id) }}">
                                            <i class="icon-base ti tabler-bed icon-xs me-2"></i>
                                            {{ $row->bed ? 'Change Bed' : 'Assign Bed' }}
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-5">
                            <div class="mb-2"><i class="ti tabler-inbox fs-1 opacity-50"></i></div>
                            No pending admission requests.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mt-4">
        <div class="text-muted small">
            Showing {{ $admissions->firstItem() ?? 0 }} to {{ $admissions->lastItem() ?? 0 }} of {{ $admissions->total() }} entries
        </div>
        {{ $admissions->links() }}
    </div>
</div>
