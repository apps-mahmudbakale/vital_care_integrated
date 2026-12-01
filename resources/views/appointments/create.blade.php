<div class="modal-header border-bottom">
    <h5 class="modal-title fw-bold">Schedule New Appointment</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<form action="{{ route('app.appointments.store') }}" method="POST" id="appointmentForm"
      data-modal-form data-refresh="appointment-form">
    @csrf
    <div class="modal-body">
        <div class="row">
            <!-- Patient Selection -->
            <div class="form-group col-md-12 mb-3">
                <label class="form-label">
                    Patient <span class="text-danger">*</span>
                </label>
                <select name="patient_id" class="select2 form-select" required>
                    <option value="">Select Patient</option>
                    @foreach($patients as $patient)
                        <option value="{{ $patient->id }}" @selected((string) $patient->id === (string) ($selectedPatientId ?? null))>
                            {{ $patient->user->firstname }} {{ $patient->user->lastname }} ({{ $patient->hospital_no }})
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Appointment Type -->
            <div class="form-group col-md-6 mb-3">
                <label class="form-label">
                    Appointment Type <span class="text-danger">*</span>
                </label>
                <select name="appointment_type_id" class="select2 form-select" required>
                    <option value="">Select Type</option>
                    @foreach($appointmentTypes as $type)
                        <option value="{{ $type->id }}">{{ strtoupper($type->name) }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Clinic -->
            <div class="form-group col-md-6 mb-3">
                <label class="form-label">
                    Clinic <span class="text-danger">*</span>
                </label>
                <select name="clinic_id" class="select2 form-select" required>
                    <option value="">Select Clinic</option>
                    @foreach($clinics as $clinic)
                        <option value="{{ $clinic->id }}">{{ strtoupper($clinic->name) }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="row">
            <!-- Specialty -->
            <div class="form-group col-md-12 mb-3">
                <label class="form-label">
                    Specialty <span class="text-danger">*</span>
                </label>
                <select name="specialty_id" class="select2 form-select" id="specialty_select" required>
                    <option value="">Select Specialty</option>
                    @foreach($specialties as $specialty)
                        <option value="{{ $specialty->id }}"
                            data-price="{{ $specialty->price ?? 0 }}"
                            data-followup="{{ $specialty->follow_up_price ?? 0 }}">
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
                    <input class="form-check-input" type="checkbox" name="is_follow_up" value="1" id="id_follow_up">
                    <label class="form-check-label" for="id_follow_up">
                        Follow Up Appointment?
                    </label>
                </div>
                <div id="followup-price-info" class="text-muted small mt-1 d-none"></div>
            </div>

            <!-- All Day -->
            <div class="form-group col-md-6 mb-3">
                <div class="form-check mt-md-4">
                    <input class="form-check-input" type="checkbox" name="is_all_day" value="1" id="id_all_day">
                    <label class="form-check-label" for="id_all_day">
                        Is All Day
                    </label>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Start Time -->
            <div class="form-group col-md-6 mb-3">
                <label class="form-label">
                    Start <span class="text-danger">*</span>
                </label>
                <input type="datetime-local" class="form-control" name="start_at" id="start_at" required>
            </div>

            <!-- End Time -->
            <div class="form-group col-md-6 mb-3">
                <label class="form-label">
                    End <span class="text-danger">*</span>
                </label>
                <input type="datetime-local" class="form-control" name="end_at" id="end_at" required>
            </div>
        </div>

        <div class="row">
            <!-- Notes -->
            <div class="form-group col-md-12 mb-3">
                <label class="form-label">Notes (Optional)</label>
                <x-summernote-input id="appointment_notes" name="notes" value="{{ old('notes') }}" height="150" placeholder="Any additional information..." />
            </div>
        </div>
    </div>

    <div class="modal-footer border-top">
        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Close</button>
        <button type="submit" class="btn btn-primary">
            <i class="ti tabler-calendar-plus me-1"></i> Schedule
        </button>
    </div>
</form>

<script>
$(document).ready(function() {
    // Submission is handled by the global modal handler in layouts/app.blade.php
    // (data-modal-form). It sends the AJAX headers explicitly and shows both
    // inline validation errors and the success notification.

    // After a successful save, refresh any appointment widgets on the current
    // page and offer an immediate check-in for same-day appointments.
    $(document).off('global-modal:saved.appointmentForm').on('global-modal:saved.appointmentForm', function (e, payload) {
        if (!payload || !payload.form || payload.form.attr('id') !== 'appointmentForm') return;

        const response = payload.response || {};
        if (typeof window.Livewire === 'undefined') return;

        window.Livewire.dispatch('refreshAppointments');
        window.Livewire.dispatch('refreshCalendar');

        if (response.check_in_prompt) {
            window.Livewire.dispatch('confirm-checkin', {
                id: response.appointment_id,
                patient: response.patient_name
            });
        }
    });

    if ($.fn.select2) {
        const $modal = $('#global-modal');
        const select2Options = $modal.length ? { dropdownParent: $modal } : {};
        $('.select2', $('#appointmentForm').length ? $('#appointmentForm') : document).select2(select2Options);
    }

    // All-day: set start and end to same date, different times (00:00 / 23:59)
    $('#id_all_day').on('change', function() {
        if (this.checked) {
            const today = new Date();
            const dateStr = today.toISOString().slice(0, 10);
            $('#start_at').val(dateStr + 'T00:00');
            $('#end_at').val(dateStr + 'T23:59');
            $('#start_at, #end_at').prop('readonly', true);
        } else {
            $('#start_at, #end_at').prop('readonly', false).val('');
        }
    });

    // Follow-up: show the follow-up price for the selected specialty
    function updateFollowUpInfo() {
        const selected = $('#specialty_select option:selected');
        const isFollowUp = $('#id_follow_up').is(':checked');
        const infoEl = $('#followup-price-info');

        if (selected.val() && isFollowUp) {
            const price = parseFloat(selected.data('followup') || 0);
            infoEl.text('Follow-up charge: ₦' + price.toLocaleString('en-NG', {minimumFractionDigits: 2})).removeClass('d-none');
        } else if (selected.val() && !isFollowUp) {
            const price = parseFloat(selected.data('price') || 0);
            infoEl.text('Consultation charge: ₦' + price.toLocaleString('en-NG', {minimumFractionDigits: 2})).removeClass('d-none');
        } else {
            infoEl.addClass('d-none');
        }
    }

    $('#id_follow_up, #specialty_select').on('change', updateFollowUpInfo);
});
</script>
