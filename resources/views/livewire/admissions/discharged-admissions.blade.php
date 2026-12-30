<div class="card-body">
    {{-- Filters --}}
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <label class="form-label" for="discharged-search">Search</label>
            <input type="text" id="discharged-search" wire:model.live.debounce.400ms="search"
                   class="form-control" placeholder="Patient name or hospital no...">
        </div>
        <div class="col-md-3">
            <label class="form-label" for="discharged-patient-filter">Filter By Patient</label>
            <select id="discharged-patient-filter" wire:model.live="patient_id" class="form-select">
                <option value="">All Patients</option>
                @foreach($admissionPatients as $patient)
                    <option value="{{ $patient->id }}">
                        {{ $patient->user?->FullName() ?? 'Unknown patient' }} — {{ $patient->hospital_no }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="discharged-ward">Filter By Ward</label>
            <select id="discharged-ward" wire:model.live="ward_id" class="form-select">
                <option value="">All Wards</option>
                @foreach($wards as $ward)
                    <option value="{{ $ward->id }}">{{ $ward->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="discharged-per-page">Per Page</label>
            <select id="discharged-per-page" wire:model.live="perPage" class="form-select">
                <option value="10">10</option>
                <option value="25">25</option>
                <option value="50">50</option>
                <option value="100">100</option>
            </select>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <label class="form-label" for="discharged-from">Discharged From</label>
            <input type="date" id="discharged-from" wire:model.live="discharged_from" class="form-control">
        </div>
        <div class="col-md-3">
            <label class="form-label" for="discharged-to">Discharged To</label>
            <input type="date" id="discharged-to" wire:model.live="discharged_to" class="form-control">
        </div>
        <div class="col-md-3 d-flex align-items-end">
            @if($discharged_from !== '' || $discharged_to !== '')
                <button type="button" class="btn btn-label-secondary" wire:click="$set('discharged_from', ''); $set('discharged_to', '')">
                    <i class="ti tabler-x me-1"></i> Clear Dates
                </button>
            @endif
        </div>
    </div>

    {{-- Table --}}
    <div class="table-responsive">
        <table class="table table-hover border-top align-middle">
            <thead>
                <tr>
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
                            Ward / Bed
                            @if($sortBy === 'ward_name')
                                <i class="ti ti-{{ $sortDirection === 'asc' ? 'arrow-up' : 'arrow-down' }}"></i>
                            @endif
                        </span>
                    </th>
                    <th class="{{ $sortBy === 'admitted_at' ? 'dt-ordering-' . $sortDirection : '' }}">
                        <span class="dt-column-title" role="button" wire:click="setSortBy('admitted_at')" style="cursor:pointer">
                            Admitted
                            @if($sortBy === 'admitted_at')
                                <i class="ti ti-{{ $sortDirection === 'asc' ? 'arrow-up' : 'arrow-down' }}"></i>
                            @endif
                        </span>
                    </th>
                    <th class="{{ $sortBy === 'discharged_at' ? 'dt-ordering-' . $sortDirection : '' }}">
                        <span class="dt-column-title" role="button" wire:click="setSortBy('discharged_at')" style="cursor:pointer">
                            Discharged
                            @if($sortBy === 'discharged_at')
                                <i class="ti ti-{{ $sortDirection === 'asc' ? 'arrow-up' : 'arrow-down' }}"></i>
                            @endif
                        </span>
                    </th>
                    <th>Duration</th>
                    <th class="{{ $sortBy === 'outcome' ? 'dt-ordering-' . $sortDirection : '' }}">
                        <span class="dt-column-title" role="button" wire:click="setSortBy('outcome')" style="cursor:pointer">
                            Outcome
                            @if($sortBy === 'outcome')
                                <i class="ti ti-{{ $sortDirection === 'asc' ? 'arrow-up' : 'arrow-down' }}"></i>
                            @endif
                        </span>
                    </th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($admissions as $admission)
                    <tr>
                        <td>
                            <div class="fw-medium text-heading">
                                {{ $admission->patient?->user?->FullName() ?? 'Unknown patient' }}
                            </div>
                            <small class="text-muted">{{ $admission->patient?->hospital_no }}</small>
                        </td>
                        <td>
                            <div class="fw-medium">{{ $admission->ward?->name ?? '—' }}</div>
                            <small class="text-muted">Bed: {{ $admission->bed?->name ?? '—' }}</small>
                        </td>
                        <td>
                            <div class="small fw-medium">{{ $admission->admitted_at?->format('d M, Y') ?? '—' }}</div>
                            <div class="small text-muted">{{ $admission->admitted_at?->format('h:i A') }}</div>
                        </td>
                        <td>
                            <div class="small fw-medium">{{ $admission->discharged_at?->format('d M, Y') ?? '—' }}</div>
                            <div class="small text-muted">{{ $admission->discharged_at?->format('h:i A') }}</div>
                        </td>
                        <td>
                            @if($admission->discharged_at)
                                <span class="badge bg-label-secondary">
                                    {{ $admission->admitted_at?->diffForHumans($admission->discharged_at, true) }}
                                </span>
                            @else
                                <span class="text-muted small">—</span>
                            @endif
                        </td>
                        <td>
                            @if($admission->outcome)
                                <span class="badge bg-label-secondary">
                                    {{ \App\Models\Admission::OUTCOMES[$admission->outcome] ?? ucfirst($admission->outcome) }}
                                </span>
                            @else
                                —
                            @endif
                        </td>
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
                                        <a class="dropdown-item"
                                           href="{{ route('app.admissions.show', $admission->id) }}">
                                            <i class="icon-base ti tabler-eye icon-xs me-2"></i>
                                            View
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item"
                                           href="{{ route('app.admissions.certificate', $admission->id) }}"
                                           target="_blank">
                                            <i class="icon-base ti tabler-certificate icon-xs me-2"></i>
                                            Certificate
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-5">
                            <div class="mb-2"><i class="ti tabler-user-x fs-1 opacity-50"></i></div>
                            No discharged patients found.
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
