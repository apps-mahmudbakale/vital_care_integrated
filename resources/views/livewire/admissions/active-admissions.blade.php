<div class="card-body">
    {{-- Filters --}}
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <label class="form-label" for="active-search">Search</label>
            <input type="text" id="active-search" wire:model.live.debounce.400ms="search"
                   class="form-control" placeholder="Patient name or hospital no...">
        </div>
        <div class="col-md-3">
            <label class="form-label" for="active-patient-filter">Filter By Patient</label>
            <select id="active-patient-filter" wire:model.live="patient_id" class="form-select">
                <option value="">All Patients</option>
                @foreach($admissionPatients as $patient)
                    <option value="{{ $patient->id }}">
                        {{ $patient->user?->FullName() ?? 'Unknown patient' }} — {{ $patient->hospital_no }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="active-ward-filter">Filter By Ward</label>
            <select id="active-ward-filter" wire:model.live="ward_id" class="form-select">
                <option value="">All Wards</option>
                @foreach($wards as $ward)
                    <option value="{{ $ward->id }}">{{ $ward->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="active-per-page">Per Page</label>
            <select id="active-per-page" wire:model.live="perPage" class="form-select">
                <option value="10">10</option>
                <option value="25">25</option>
                <option value="50">50</option>
                <option value="100">100</option>
            </select>
        </div>
    </div>

    {{-- Admissions Table --}}
    <div class="table-responsive">
        <table class="table table-hover border-top">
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
                    <th class="{{ $sortBy === 'hospital_no' ? 'dt-ordering-' . $sortDirection : '' }}">
                        <span class="dt-column-title" role="button" wire:click="setSortBy('hospital_no')" style="cursor:pointer">
                            Hospital No
                            @if($sortBy === 'hospital_no')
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
                    <th class="{{ $sortBy === 'bed_name' ? 'dt-ordering-' . $sortDirection : '' }}">
                        <span class="dt-column-title" role="button" wire:click="setSortBy('bed_name')" style="cursor:pointer">
                            Bed
                            @if($sortBy === 'bed_name')
                                <i class="ti ti-{{ $sortDirection === 'asc' ? 'arrow-up' : 'arrow-down' }}"></i>
                            @endif
                        </span>
                    </th>
                    <th class="{{ $sortBy === 'admitted_at' ? 'dt-ordering-' . $sortDirection : '' }}">
                        <span class="dt-column-title" role="button" wire:click="setSortBy('admitted_at')" style="cursor:pointer">
                            Admitted At
                            @if($sortBy === 'admitted_at')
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
                        <td>{{ $admission->patient?->user?->FullName() ?? 'Unknown patient' }}</td>
                        <td>{{ $admission->patient?->hospital_no ?? '—' }}</td>
                        <td>{{ $admission->ward?->name ?? '—' }}</td>
                        <td>
                            @if($admission->bed)
                                {{ $admission->bed->name }}
                            @else
                                <span class="badge bg-label-warning">Unassigned</span>
                            @endif
                        </td>
                        <td>{{ $admission->admitted_at->format('d M Y H:i') }}</td>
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
                                            <i class="icon-base ti tabler-user-check icon-xs me-2"></i>
                                            View
                                        </a>
                                    </li>
                                    @if(!$admission->bed)
                                        <li>
                                            <a class="dropdown-item"
                                               href="#"
                                               data-bs-toggle="modal"
                                               data-bs-target="#global-modal"
                                               data-url="{{ route('app.admissions.assign-bed.form', $admission->id) }}">
                                                <i class="icon-base ti tabler-bed icon-xs me-2"></i>
                                                Assign Bed
                                            </a>
                                        </li>
                                    @endif
                                    <li>
                                        <a class="dropdown-item"
                                           href="#"
                                           data-bs-toggle="modal"
                                           data-bs-target="#global-modal"
                                           data-url="{{ route('app.admissions.discharge.form', $admission->id) }}">
                                            <i class="icon-base ti tabler-logout icon-xs me-2"></i>
                                            Discharge
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-5">
                            <div class="mb-2"><i class="ti tabler-user-check fs-1 opacity-50"></i></div>
                            No active admissions found.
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
