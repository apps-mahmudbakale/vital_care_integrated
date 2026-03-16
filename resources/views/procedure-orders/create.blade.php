<div class="modal-header">
    <h5 class="modal-title">Schedule Procedure: {{ $patient->user->FullName() }}</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<form action="{{ route('app.procedure-orders.store') }}" method="POST">
    @csrf
    <input type="hidden" name="patient_id" value="{{ $patient->id }}">
    
    <div class="modal-body">
        <div class="row g-6">
            <div class="col-md-12">
                <label class="form-label" for="procedure_id">Select Procedure</label>
                <select id="procedure_id" name="procedure_id" class="form-select select2" required>
                    <option value="">-- Select Procedure --</option>
                    @foreach($procedures as $procedure)
                        <option value="{{ $procedure->id }}">{{ $procedure->name }} (₦{{ number_format($procedure->price, 2) }})</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-12 mt-3">
                <label class="form-label" for="notes">Pre-procedure Notes / Instructions (Optional)</label>
                <textarea id="notes" name="notes" class="form-control" rows="3" placeholder="e.g. Fasting required, specific equipment needed..."></textarea>
            </div>
        </div>
    </div>

    <div class="modal-footer">
        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">Schedule Procedure</button>
    </div>
</form>

<script>
    $(document).ready(function() {
        if ($('.select2').length) {
            $('.select2').each(function() {
                var $this = $(this);
                $this.wrap('<div class="position-relative"></div>').select2({
                    placeholder: 'Select value',
                    dropdownParent: $this.parent()
                });
            });
        }
    });
</script>
