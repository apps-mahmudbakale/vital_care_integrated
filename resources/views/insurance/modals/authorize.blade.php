@php
    $patient = $billing->patient;
    $patientName = trim(($patient?->user->firstname ?? '') . ' ' . ($patient?->user->lastname ?? ''));
    $gross = (float) ($billing->gross_amount ?: $billing->amount);
    $covered = (float) $billing->covered_amount;
    $patientShare = (float) $billing->outstanding();
@endphp
<div class="modal-header">
    <div>
        <h5 class="modal-title mb-1">{{ $billing->is_approved ? 'Transfer Bill' : 'Authorise Transaction' }}</h5>
        <div class="small text-muted">
            {{ \Illuminate\Support\Str::limit($billing->service, 60) }}
            @if($billing->bill_ref) &middot; {{ $billing->bill_ref }} @endif
        </div>
    </div>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>

<form method="POST" data-modal-form
      action="{{ route('app.insurance.transfer', $billing) }}" id="authorize-transfer-form">
    @csrf
    <div class="modal-body">
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <div class="small text-muted">Patient</div>
                <div class="fw-medium">{{ $patientName ?: 'Unknown' }}</div>
                <div class="small text-muted">{{ $patient?->hospital_no }}</div>
            </div>
            <div class="col-md-6">
                <div class="small text-muted">Current sponsor</div>
                <div class="fw-medium">{{ $billing->plan?->name ?? 'No plan (self pay)' }}</div>
                <div class="small text-muted">Gross ₦{{ number_format($gross, 2) }} &middot; Covered ₦{{ number_format($covered, 2) }}</div>
            </div>
        </div>

        @if($billing->is_transferred)
            <div class="alert alert-info d-flex align-items-center py-2">
                <i class="ti tabler-arrows-exchange me-2"></i>
                <span class="small">Already transferred {{ $billing->transferred_at?->format('d M Y H:i') }}. Transferring again will replace the sponsor and split.</span>
            </div>
        @endif

        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="payer_id">Insurance Plan</label>
                <select name="payer_id" id="payer_id" class="form-select select2" required>
                    @foreach($plans as $plan)
                        <option value="{{ $plan->id }}" @selected($billing->plan_id === $plan->id || (!$billing->plan_id && $patient?->hmo_plan_id === $plan->id))>{{ $plan->name }}</option>
                    @endforeach
                </select>
                <div class="form-text">What the sponsor will cover for this service.</div>
            </div>

            <div class="col-md-6">
                <label class="form-label" for="transfer-amount">Total Due Amount</label>
                <div class="input-group">
                    <span class="input-group-text">₦</span>
                    <input type="number" step="0.01" min="0" max="{{ $gross }}" name="amount" id="transfer-amount"
                           class="form-control" value="{{ number_format($covered > 0 ? $covered : $gross, 2, '.', '') }}">
                </div>
                <div class="form-text">Cannot exceed the gross of ₦{{ number_format($gross, 2) }}.</div>
            </div>

            <div class="col-md-6">
                <label class="form-label" for="authorization_number">Authorisation Number</label>
                <input type="text" name="authorization_number" id="authorization_number" class="form-control"
                       value="{{ $billing->auth_code }}" placeholder="e.g. AUTH-238192">
                <div class="form-text">Required by most sponsors before payment.</div>
            </div>

            <div class="col-md-6">
                <div class="small text-muted mb-1">Difference</div>
                <div class="d-flex align-items-center gap-2">
                    <h4 class="mb-0" id="transfer-difference">₦0.00</h4>
                    <span class="badge bg-label-warning" id="transfer-difference-badge" style="display: none;">patient pays</span>
                </div>
                <div class="form-text">Billed to the patient when the sponsor covers less than the gross.</div>
            </div>

            <div class="col-12">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="review" value="1" id="review-later"
                           @checked(!$billing->is_approved)>
                    <label class="form-check-label" for="review-later">
                        Review later — hold this bill for the billing officer instead of sending it to the sponsor
                    </label>
                </div>
            </div>
        </div>

        <div class="mt-4 pt-3 border-top">
            <div class="d-flex flex-wrap gap-3 small">
                <div><span class="text-muted">Gross:</span> ₦{{ number_format($gross, 2) }}</div>
                <div><span class="text-muted">Patient currently owes:</span> ₦{{ number_format($patientShare, 2) }}</div>
                @if((float) $billing->written_off_amount > 0)
                    <div><span class="text-muted">Already written off:</span> ₦{{ number_format($billing->written_off_amount, 2) }}</div>
                @endif
            </div>
        </div>
    </div>

    <div class="modal-footer flex-wrap gap-2">
        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Close</button>
        <button type="submit" class="btn btn-outline-primary"
                formaction="{{ route('app.insurance.authorize.store', $billing) }}">
            <i class="ti tabler-shield-check me-1"></i> {{ $billing->is_approved ? 'Just update authorisation' : 'Authorise' }}
        </button>
        <button type="submit" class="btn btn-primary">
            <i class="ti tabler-arrows-exchange me-1"></i> Transfer
        </button>
    </div>
</form>

@push('scripts')
<script>
    (function () {
        const gross = {{ (float) $gross }};
        const amount = document.getElementById('transfer-amount');
        const diff = document.getElementById('transfer-difference');
        const badge = document.getElementById('transfer-difference-badge');

        function money(v) { return '₦' + (v || 0).toLocaleString('en-NG', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }

        function recalc() {
            const covered = Math.min(Math.max(parseFloat(amount.value) || 0, 0), gross);
            const difference = Math.max(0, gross - covered);
            diff.textContent = money(difference);
            diff.classList.toggle('text-warning', difference > 0);
            badge.style.display = difference > 0 ? '' : 'none';
        }

        amount.addEventListener('input', recalc);
        recalc();

        if (window.jQuery && jQuery.fn.select2) {
            jQuery('#payer_id').select2({ dropdownParent: jQuery('#global-modal'), width: '100%' });
        }
    })();
</script>
@endpush
