<div class="card-body">
    <div class="mb-4">
        <form method="GET" data-admission-tab-filter="inbound" class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="inbound-patient-filter">Filter By Patient</label>
                <select id="inbound-patient-filter"
                        name="patient_id"
                        class="form-select select2-admission-filter"
                        data-placeholder="Search patient...">
                    <option value=""></option>
                    @foreach($requestPatients as $patient)
                        <option value="{{ $patient->id }}"
                            @selected((string) $patientId === (string) $patient->id)>
                            {{ $patient->user?->FullName() ?? 'Unknown patient' }} — {{ $patient->hospital_no }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-6">
                <label class="form-label" for="inbound-ward-filter">Filter By Ward</label>
                <select id="inbound-ward-filter"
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
    </div>

    @include('admissions.partials.requests', ['requests' => $requests])

</div>
