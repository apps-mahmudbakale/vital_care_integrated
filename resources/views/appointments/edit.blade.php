<div class="modal-header border-bottom">
    <h5 class="modal-title fw-bold"><i class="ti tabler-calendar-edit me-2"></i>Edit Appointment</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<form action="{{ route('app.appointments.update', $appointment->id) }}" method="POST" id="editAppointmentForm">
    @csrf
    @method('PUT')
    <div class="modal-body">
        <div class="row">
            <!-- Patient Selection -->
            <div class="form-group col-md-12 mb-3">
                <label class="form-label">Patient <span class="text-danger">*</span></label>
                <select name="patient_id" class="select2 form-select" required>
                    <option value="">Select Patient</option>
                    @foreach($patients as $patient)
                        <option value="{{ $patient->id }}"
                            {{ $appointment->patient_id == $patient->id ? 'selected' : '' }}>
                            {{ $patient->user->firstname }} {{ $patient->user->lastname }} ({{ $patient->hospital_no }})
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Appointment Type -->
            <div class="form-group col-md-6 mb-3">
                <label class="form-label">Appointment Type <span class="text-danger">*</span></label>
                <select name="appointment_type_id" class="select2 form-select" required>
                    <option value="">Select Type</option>
                    @foreach($appointmentTypes as $type)
                        <option value="{{ $type->id }}"
                            {{ $appointment->appointment_type_id == $type->id ? 'selected' : '' }}>
                            {{ strtoupper($type->name) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Clinic -->
            <div class="form-group col-md-6 mb-3">
                <label class="form-label">Clinic <span class="text-danger">*</span></label>
                <select name="clinic_id" class="select2 form-select" required>
                    <option value="">Select Clinic</option>
                    @foreach($clinics as $clinic)
                        <option value="{{ $clinic->id }}"
                            {{ $appointment->clinic_id == $clinic->id ? 'selected' : '' }}>
                            {{ strtoupper($clinic->name) }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="row">
            <!-- Specialty -->
            <div class="form-group col-md-12 mb-3">
                <label class="form-label">Specialty <span class="text-danger">*</span></label>
                <select name="specialty_id" class="select2 form-select" id="edit_specialty_select" required>
                    <option value="">Select Specialty</option>
                    @foreach($specialties as $specialty)
                        <option value="{{ $specialty->id }}"
                            data-price="{{ $specialty->price ?? 0 }}"
                            data-followup="{{ $specialty->follow_up_price ?? 0 }}"
                            {{ $appointment->specialty_id == $specialty->id ? 'selected' : '' }}>
                            {{ strtoupper($specialty->name) }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="row">
            <!-- Follow Up -->
            <div class="form-group col-md-6 mb-3">
                <div class="form-check mt-md-4">
                    <input class="form-check-input" type="checkbox" name="is_follow_up" value="1"
                        id="edit_is_follow_up" {{ $appointment->is_follow_up ? 'checked' : '' }}>
                    <label class="form-check-label" for="edit_is_follow_up">Follow Up Appointment?</label>
                </div>
                <div id="edit-followup-price-info" class="text-muted small mt-1 d-none"></div>
            </div>

            <!-- All Day -->
            <div class="form-group col-md-6 mb-3">
                <div class="form-check mt-md-4">
                    <input class="form-check-input" type="checkbox" name="is_all_day" value="1"
                        id="edit_is_all_day" {{ $appointment->is_all_day ? 'checked' : '' }}>
                    <label class="form-check-label" for="edit_is_all_day">Is All Day</label>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Start Time -->
            <div class="form-group col-md-6 mb-3">
                <label class="form-label">Start <span class="text-danger">*</span></label>
                <input type="datetime-local" class="form-control" name="start_at" id="edit_start_at"
                    value="{{ $appointment->start_at->format('Y-m-d\TH:i') }}" required>
            </div>

            <!-- End Time -->
            <div class="form-group col-md-6 mb-3">
                <label class="form-label">End <span class="text-danger">*</span></label>
                <input type="datetime-local" class="form-control" name="end_at" id="edit_end_at"
                    value="{{ $appointment->end_at->format('Y-m-d\TH:i') }}" required>
            </div>
        </div>

        <div class="row">
            <!-- Notes -->
            <div class="form-group col-md-12 mb-3">
                <label class="form-label">Notes (Optional)</label>
                <textarea class="form-control" name="notes" rows="2"
                    placeholder="Any additional information...">{{ $appointment->notes }}</textarea>
            </div>
        </div>
    </div>

    <div class="modal-footer border-top">
        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Close</button>
        <button type="submit" class="btn btn-warning">
            <i class="ti tabler-device-floppy me-1"></i> Save Changes
        </button>
    </div>
</form>

<script>
$(document).ready(function() {
    $('#editAppointmentForm').on('submit', function(e) {
        e.preventDefault();
        let form = $(this);
        let url  = form.attr('action');
        let data = form.serialize();

        $.ajax({
            url: url,
            method: 'POST',
            data: data,
            success: function(response) {
                $('#global-modal').modal('hide');
                // Safely dispatch Livewire events — Livewire may not exist on all pages
                function safeDispatch(event, data) {
                    if (typeof window.Livewire !== 'undefined') {
                        window.Livewire.dispatch(event, data);
                    }
                }
                safeDispatch('refreshAppointments');
                safeDispatch('refreshCalendar');
                safeDispatch('notify', { type: 'success', message: response.message });
            },
            error: function(xhr) {
                let errors = xhr.responseJSON?.errors ?? {};
                let errorMsg = Object.values(errors).map(e => e[0]).join('<br>');
                Swal.fire('Validation Error', errorMsg || 'Something went wrong.', 'error');
            }
        });
    });

    if ($.fn.select2) {
        $('.select2').select2({ dropdownParent: $('#global-modal') });
    }

    // All-day toggle
    $('#edit_is_all_day').on('change', function() {
        if (this.checked) {
            const dateStr = new Date().toISOString().slice(0, 10);
            $('#edit_start_at').val(dateStr + 'T00:00');
            $('#edit_end_at').val(dateStr + 'T23:59');
            $('#edit_start_at, #edit_end_at').prop('readonly', true);
        } else {
            $('#edit_start_at, #edit_end_at').prop('readonly', false);
        }
    });

    // Follow-up: show applicable charge
    function updateEditFollowUpInfo() {
        const selected  = $('#edit_specialty_select option:selected');
        const isFollowUp = $('#edit_is_follow_up').is(':checked');
        const infoEl    = $('#edit-followup-price-info');

        if (selected.val()) {
            const price = parseFloat(isFollowUp
                ? (selected.data('followup') || 0)
                : (selected.data('price')    || 0));
            const label = isFollowUp ? 'Follow-up charge' : 'Consultation charge';
            infoEl.text(label + ': ₦' + price.toLocaleString('en-NG', { minimumFractionDigits: 2 })).removeClass('d-none');
        } else {
            infoEl.addClass('d-none');
        }
    }

    $('#edit_is_follow_up, #edit_specialty_select').on('change', updateEditFollowUpInfo);
    updateEditFollowUpInfo(); // run on load to show current price
});
</script>
