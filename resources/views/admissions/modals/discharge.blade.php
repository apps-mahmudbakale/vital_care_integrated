<div class="modal-header">
    <div>
        <h5 class="modal-title mb-0">Discharge Patient</h5>
        <small class="text-muted">
            {{ $admission->patient->user->FullName() }}
            · {{ $admission->admission_no }}
            · {{ $admission->ward?->name }} {{ $admission->bed?->name }}
        </small>
    </div>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<form method="POST"
      action="{{ route('app.admissions.discharge', $admission) }}"
      data-modal-form
      data-reload="1">
    @csrf
    <div class="modal-body">
        @php($balance = $admission->outstandingBalance())

        <div class="alert {{ $balance > 0 ? 'alert-warning' : 'alert-success' }} d-flex align-items-center gap-2">
            <i class="ti tabler-receipt icon-lg"></i>
            <div class="small">
                @if($balance > 0)
                    Outstanding balance on this admission: <strong>₦{{ number_format($balance, 2) }}</strong>
                @else
                    No outstanding balance on this admission.
                @endif
            </div>
        </div>

        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="discharge-at">Discharge Date/Time</label>
                <input type="text" name="discharged_at" id="discharge-at" class="form-control flatpickr-datetime"
                       value="{{ now()->format('Y-m-d H:i') }}" autocomplete="off">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="discharge-outcome">Outcome</label>
                <select name="outcome" id="discharge-outcome" class="form-select" required>
                    <option value="">Select outcome</option>
                    @foreach(\App\Models\Admission::OUTCOMES as $value => $label)
                        <option value="{{ $value }}" @selected(old('outcome') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 d-none" data-cause-wrapper>
                <label class="form-label" for="discharge-cause">Cause of Death</label>
                <textarea name="cause_of_death" id="discharge-cause" rows="2" class="form-control"></textarea>
            </div>

            <div class="col-12">
                <label class="form-label d-block">Settlement</label>
                <div class="form-check mb-1">
                    <input class="form-check-input" type="radio" name="settlement" id="settlement-bill" value="bill" checked>
                    <label class="form-check-label" for="settlement-bill">Bill as discharged patient (keep the balance)</label>
                </div>
                @role('admin')
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="settlement" id="settlement-waive" value="waive">
                        <label class="form-check-label" for="settlement-waive">Waive outstanding balance</label>
                    </div>
                @endrole
            </div>

            @role('admin')
                <div class="col-12 d-none" data-waiver-wrapper>
                    <label class="form-label" for="discharge-waiver">Waiver Reason</label>
                    <textarea name="settlement_waiver_reason" id="discharge-waiver" rows="2" class="form-control"></textarea>
                </div>
            @endrole
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-danger" data-loading-text="Discharging...">
            <i class="ti tabler-logout me-1"></i> Discharge
        </button>
    </div>
</form>

<script>
    (function () {
        const outcome = document.getElementById('discharge-outcome');
        const causeWrapper = document.querySelector('[data-cause-wrapper]');
        const waiverWrapper = document.querySelector('[data-waiver-wrapper]');
        const radios = document.querySelectorAll('input[name="settlement"]');

        function toggleCause() {
            if (!causeWrapper) return;
            causeWrapper.classList.toggle('d-none', outcome.value !== 'died');
        }

        function toggleWaiver() {
            if (!waiverWrapper) return;
            const chosen = document.querySelector('input[name="settlement"]:checked');
            waiverWrapper.classList.toggle('d-none', !chosen || chosen.value !== 'waive');
        }

        outcome && outcome.addEventListener('change', toggleCause);
        radios.forEach(function (radio) { radio.addEventListener('change', toggleWaiver); });

        const dateInput = document.getElementById('discharge-at');
        if (dateInput && window.flatpickr) {
            flatpickr(dateInput, {
                enableTime: true,
                dateFormat: 'Y-m-d H:i',
                defaultDate: dateInput.value || 'today',
                maxDate: 'today',
            });
        }

        toggleCause();
        toggleWaiver();
    })();
</script>
