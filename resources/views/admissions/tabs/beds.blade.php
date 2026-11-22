<div class="card-body">
    <form method="GET" data-admission-tab-filter="beds" class="row g-3 mb-4">
        <div class="col-md-6">
            <label class="form-label" for="beds-patient-filter">Filter By Patient</label>
            <select id="beds-patient-filter"
                    name="patient_id"
                    class="form-select select2-admission-filter"
                    data-placeholder="Search patient...">
                <option value=""></option>
                @foreach($bedPatients as $patient)
                    <option value="{{ $patient->id }}"
                        @selected((string) $patientId === (string) $patient->id)>
                        {{ $patient->user?->FullName() ?? 'Unknown patient' }} — {{ $patient->hospital_no }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-6">
            <label class="form-label" for="beds-ward-filter">Filter By Ward</label>
            <select id="beds-ward-filter"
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

    @include('admissions.partials.bed-status', ['bedRows' => $bedRows])

</div>
