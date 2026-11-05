<div class="row g-3 mb-4">
    <div class="col-md-8">
        <form id="discharged-search-form" class="d-flex gap-2">
            <div class="input-group input-group-merge">
                <span class="input-group-text"><i class="ti tabler-search"></i></span>
                <input type="text" name="search" id="discharged-search" class="form-control"
                    placeholder="Search by patient name or hospital number..."
                    value="{{ $search }}">
            </div>
            <select name="ward_id" id="discharged-ward" class="form-select" style="max-width:200px;">
                <option value="">All Wards</option>
                @foreach($wards as $ward)
                    <option value="{{ $ward->id }}" {{ $ward_id == $ward->id ? 'selected' : '' }}>
                        {{ $ward->name }}
                    </option>
                @endforeach
            </select>
        </form>
    </div>
</div>

<div class="table-responsive">
    <table class="table table-hover border-top">
        <thead>
            <tr>
                <th>Patient</th>
                <th>Ward / Bed</th>
                <th>Admitted</th>
                <th>Discharged</th>
                <th>Duration</th>
                <th class="text-end">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($admissions as $admission)
                <tr>
                    <td>
                        <div class="d-flex align-items-center">
                            <div class="avatar avatar-sm me-2">
                                <span class="avatar-initial rounded-circle bg-label-secondary">
                                    {{ substr($admission->patient->user->firstname, 0, 1) }}{{ substr($admission->patient->user->lastname, 0, 1) }}
                                </span>
                            </div>
                            <div>
                                <div class="fw-medium text-heading">
                                    {{ $admission->patient->user->firstname }} {{ $admission->patient->user->lastname }}
                                </div>
                                <small class="text-muted">{{ $admission->patient->hospital_no }}</small>
                            </div>
                        </div>
                    </td>
                    <td>
                        <div class="fw-medium">{{ $admission->ward->name }}</div>
                        <small class="text-muted">Bed: {{ $admission->bed->name }}</small>
                    </td>
                    <td>
                        <div class="small fw-medium">{{ $admission->admitted_at->format('d M, Y') }}</div>
                        <div class="small text-muted">{{ $admission->admitted_at->format('h:i A') }}</div>
                    </td>
                    <td>
                        @if($admission->discharged_at)
                            <div class="small fw-medium">{{ $admission->discharged_at->format('d M, Y') }}</div>
                            <div class="small text-muted">{{ $admission->discharged_at->format('h:i A') }}</div>
                        @else
                            <span class="text-muted small">—</span>
                        @endif
                    </td>
                    <td>
                        @if($admission->discharged_at)
                            <span class="badge bg-label-secondary">
                                {{ $admission->admitted_at->diffForHumans($admission->discharged_at, true) }}
                            </span>
                        @endif
                    </td>
                    <td class="text-end">
                        <a href="{{ route('app.admissions.show', $admission->id) }}"
                           class="btn btn-sm btn-icon btn-label-secondary"
                           title="View">
                            <i class="ti tabler-eye"></i>
                        </a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center text-muted py-5">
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

<script>
    (function () {
        const baseUrl = '{{ route('app.admission.discharged') }}';
        let debounceTimer;

        function applyFilter() {
            const search  = document.getElementById('discharged-search').value;
            const ward_id = document.getElementById('discharged-ward').value;
            const params  = new URLSearchParams({ search, ward_id });
            loadTabContent(baseUrl + '?' + params.toString());
        }

        document.getElementById('discharged-search').addEventListener('input', function () {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(applyFilter, 400);
        });

        document.getElementById('discharged-ward').addEventListener('change', applyFilter);
    })();
</script>
