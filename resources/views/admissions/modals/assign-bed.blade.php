<div class="modal-header">
    <div>
        <h5 class="modal-title mb-0">Assign Bed</h5>
        <small class="text-muted">
            {{ $admission->patient->user->FullName() }}
            · {{ $admission->admission_no }}
            @if($admission->bed)
                · currently {{ $admission->ward?->name }} {{ $admission->bed->name }}
            @endif
        </small>
    </div>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<form method="POST"
      action="{{ route('app.admissions.assign-bed', $admission) }}"
      data-modal-form
      data-reload="1">
    @csrf
    <div class="modal-body">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="assign-ward">Ward</label>
                <select name="ward_id" id="assign-ward" class="form-select assign-ward-select" required>
                    <option value="">Select ward</option>
                    @foreach($wards as $ward)
                        <option value="{{ $ward->id }}" @selected($admission->ward_id == $ward->id)>{{ $ward->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="assign-bed">Bed</label>
                <select name="bed_id" id="assign-bed" class="form-select assign-bed-select" required>
                    <option value="">Select a free bed</option>
                    @foreach($beds as $bed)
                        <option value="{{ $bed->id }}" @selected($admission->bed_id == $bed->id)>
                            {{ $bed->name }} (₦{{ number_format((float) $bed->price, 2) }})
                        </option>
                    @endforeach
                </select>
                <small class="text-muted">Only free beds are listed.</small>
            </div>
            <div class="col-12">
                <label class="form-label" for="assign-reason">Reason / Note</label>
                <textarea name="reason" id="assign-reason" rows="2" class="form-control"
                          placeholder="Optional — e.g. moved for closer monitoring. Recorded in the admission transfer log."></textarea>
            </div>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary" data-loading-text="Assigning...">
            <i class="ti tabler-bed me-1"></i> Assign Bed
        </button>
    </div>
</form>

<script>
    (function () {
        const ward = document.getElementById('assign-ward');
        const bed = document.getElementById('assign-bed');

        if (!ward || !bed) return;

        ward.addEventListener('change', function () {
            bed.innerHTML = '<option value="">Loading...</option>';

            fetch('{{ route('app.admissions.beds') }}?ward_id=' + encodeURIComponent(ward.value), {
                headers: { 'Accept': 'application/json' }
            })
                .then(function (res) { return res.json(); })
                .then(function (rows) {
                    bed.innerHTML = '<option value="">Select a free bed</option>';
                    rows.forEach(function (row) {
                        const option = document.createElement('option');
                        option.value = row.id;
                        option.textContent = row.text;
                        bed.appendChild(option);
                    });
                })
                .catch(function () {
                    bed.innerHTML = '<option value="">Unable to load beds</option>';
                });
        });
    })();
</script>
