<div class="card-body">

                {{-- Admission Filters --}}
                <form method="GET"
                      data-admission-tab-filter="active"
                      class="row g-3 mb-4">

                    <div class="col-md-6">
                        <label class="form-label" for="active-patient-filter">Filter By Patient</label>
                        <select id="active-patient-filter"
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

                    <div class="col-md-6">
                        <label class="form-label" for="active-ward-filter">Filter By Ward</label>
                        <select id="active-ward-filter"
                                name="ward_id"
                                class="form-select">
                            <option value="">All Wards</option>
                            @foreach($wards as $ward)
                                <option value="{{ $ward->id }}"
                                    @selected((string) $ward_id === (string) $ward->id)>
                                    {{ $ward->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </form>


                {{-- Admissions Table --}}
                <div class="table-responsive">

                    <table class="table table-hover border-top">

                        <thead>
                            <tr>
                                <th>Patient</th>
                                <th>Hospital No</th>
                                <th>Ward</th>
                                <th>Bed</th>

                                <th>
                                    {{ $status === 'admitted' ? 'Admitted At' : 'Discharged At' }}
                                </th>

                                @if($status === 'discharged')
                                    <th>Outcome</th>
                                @endif

                                <th>Actions</th>
                            </tr>
                        </thead>

                        <tbody>

                            @forelse($admissions as $admission)

                                <tr>

                                    <td>
                                        {{ $admission->patient?->user?->FullName() ?? 'Unknown patient' }}
                                    </td>

                                    <td>
                                        {{ $admission->patient?->hospital_no ?? '—' }}
                                    </td>

                                    <td>
                                        {{ $admission->ward?->name ?? '—' }}
                                    </td>

                                    <td>
                                        {{ $admission->bed?->name ?? '—' }}
                                    </td>

                                    <td>
                                        @if($status === 'admitted')
                                            {{ $admission->admitted_at->format('d M Y H:i') }}
                                        @else
                                            {{ $admission->discharged_at
                                                ? $admission->discharged_at->format('d M Y H:i')
                                                : 'N/A' }}
                                        @endif
                                    </td>

                                    @if($status === 'discharged')
                                        <td>
                                            @if($admission->outcome)

                                                <span class="badge bg-label-secondary">
                                                    {{ \App\Models\Admission::OUTCOMES[$admission->outcome] ?? ucfirst($admission->outcome) }}
                                                </span>

                                            @else
                                                —
                                            @endif
                                        </td>
                                    @endif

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

                                                @if($status === 'discharged')
                                                    <li>
                                                        <a class="dropdown-item"
                                                           href="{{ route('app.admissions.certificate', $admission->id) }}"
                                                           target="_blank">
                                                            <i class="icon-base ti tabler-certificate icon-xs me-2"></i>
                                                            Certificate
                                                        </a>
                                                    </li>
                                                @endif
                                            </ul>
                                        </div>

                                    </td>

                                </tr>

                            @empty

                                <tr>
                                    <td colspan="{{ $status === 'discharged' ? 7 : 6 }}"
                                        class="text-center text-muted py-5">

                                        No {{ $status === 'admitted' ? 'active' : 'discharged' }} admissions found.

                                    </td>
                                </tr>

                            @endforelse

                        </tbody>

                    </table>

                </div>


                {{-- Pagination --}}
                @if($admissions->hasPages())

                    <div class="mt-4">
                        {{ $admissions->links() }}
                    </div>

                @endif

            </div>
