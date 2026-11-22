<div class="card-body">

    <form method="GET" data-admission-tab-filter="discharged" class="row g-3 mb-4">
        <div class="col-md-4">
            <label class="form-label" for="discharged-patient-filter">Filter By Patient</label>
            <select id="discharged-patient-filter"
                    name="patient_id"
                    class="form-select select2-admission-filter"
                    data-placeholder="Search patient...">
                <option value=""></option>
                @foreach($admissionPatients as $patient)
                    <option value="{{ $patient->id }}"
                        @selected((string) $patientId === (string) $patient->id)>
                        {{ $patient->user?->FullName() ?? 'Unknown patient' }} — {{ $patient->hospital_no }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-3">
            <label class="form-label" for="discharged-ward">Filter By Ward</label>
            <select name="ward_id" id="discharged-ward" class="form-select">
                <option value="">All Wards</option>
                @foreach($wards as $ward)
                    <option value="{{ $ward->id }}" @selected((string) $ward_id === (string) $ward->id)>
                        {{ $ward->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-5">
            <label class="form-label" for="discharged-date-range">Discharge Date Range</label>
            <input type="hidden" name="discharged_from" id="discharged-from" value="{{ $dischargedFrom }}">
            <input type="hidden" name="discharged_to" id="discharged-to" value="{{ $dischargedTo }}">
            <div class="input-group">
                <span class="input-group-text"><i class="ti tabler-calendar"></i></span>
                <input type="text"
                       id="discharged-date-range"
                       class="form-control admission-date-range"
                       placeholder="Any date"
                       autocomplete="off"
                       readonly
                       @if($dischargedFromDisplay && $dischargedToDisplay)
                           value="{{ $dischargedFromDisplay }} – {{ $dischargedToDisplay }}"
                       @endif>
            </div>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-hover border-top align-middle">
            <thead>
                <tr>
                    <th>Patient</th>
                    <th>Ward / Bed</th>
                    <th>Admitted</th>
                    <th>Discharged</th>
                    <th>Duration</th>
                    <th>Outcome</th>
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

    @if($admissions->hasPages())
        <div class="mt-3">
            {{ $admissions->appends(['search' => $search, 'ward_id' => $ward_id])->links('pagination::bootstrap-5') }}
        </div>
    @endif

</div>
