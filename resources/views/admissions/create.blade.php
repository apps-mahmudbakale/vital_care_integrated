<div class="modal-header">
    <h5 class="modal-title">Admit Patient: {{ $patient->user->FullName() }}</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<form action="{{ route('app.admissions.store') }}" method="POST">
    @csrf
    <input type="hidden" name="patient_id" value="{{ $patient->id }}">
    
    <div class="modal-body">
        <div class="row g-6">
            <div class="col-md-12">
                <label class="form-label" for="reason">Reason for Admission / Description (Optional)</label>
                <x-summernote-input id="reason" name="reason" value="{{ old('reason') }}" height="150" placeholder="e.g. Observation post-surgery, Severe malaria..." />
            </div>

            <div class="col-md-12 mt-3">
                <label class="form-label" for="ward_id">Select Ward</label>
                <select id="ward_id" name="ward_id" class="form-select" required onchange="filterBeds(this.value)">
                    <option value="">-- Select Ward --</option>
                    @foreach($wards as $ward)
                        <option value="{{ $ward->id }}">{{ $ward->name }} ({{ $ward->location }})</option>
                    @endforeach
                </select>
            </div>
            
            <div class="col-md-12 mt-3">
                <label class="form-label" for="bed_id">Select Bed (Optional)</label>
                <select id="bed_id" name="bed_id" class="form-select" disabled>
                    <option value="">-- No Bed (Inbound Request) --</option>
                    @foreach($wards as $ward)
                        @foreach($ward->beds as $bed)
                            <option value="{{ $bed->id }}" data-ward="{{ $ward->id }}" style="display:none">{{ $bed->name }} - ₦{{ number_format($bed->price, 2) }}</option>
                        @endforeach
                    @endforeach
                </select>
                <div class="form-text">Leave empty to add the patient to the inbound queue; assign a bed later.</div>
            </div>
        </div>
    </div>

    <div class="modal-footer">
        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">Admit Patient</button>
    </div>
</form>

<script>
    function filterBeds(wardId) {
        const bedSelect = document.getElementById('bed_id');
        const options = bedSelect.options;
        
        bedSelect.disabled = !wardId;
        bedSelect.value = "";
        
        for (let i = 0; i < options.length; i++) {
            const ward = options[i].getAttribute('data-ward');
            if (ward) {
                options[i].style.display = (ward == wardId) ? 'block' : 'none';
            }
        }
    }
</script>
