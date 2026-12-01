<div class="modal-header">
    <h5 class="modal-title">
        <i class="ti tabler-cash me-2"></i>Request Refund —
        {{ trim(($patient->user->firstname ?? '') . ' ' . ($patient->user->lastname ?? '')) ?: 'Patient' }}
    </h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>

<form method="POST"
      action="{{ route('app.billing.creditors.refund.store', $patient) }}"
      data-modal-form
      data-reload="1">
    @csrf

    <div class="modal-body">
        <div class="alert alert-info py-2 small mb-3">
            Available wallet credit:
            <strong>₦{{ number_format((float) ($wallet->balance ?? 0), 2) }}</strong>
        </div>

        <div class="mb-3">
            <label for="refund_amount" class="form-label">
                Refund Amount (₦) <span class="text-danger">*</span>
            </label>
            <input type="number"
                   id="refund_amount"
                   name="amount"
                   class="form-control"
                   min="0.01"
                   max="{{ (float) ($wallet->balance ?? 0) }}"
                   step="0.01"
                   value="{{ (float) ($wallet->balance ?? 0) }}"
                   required>
        </div>

        <div class="mb-0">
            <label for="refund_notes" class="form-label">Notes</label>
            <textarea id="refund_notes"
                      name="notes"
                      class="form-control"
                      rows="2"
                      placeholder="Optional note..."></textarea>
        </div>
    </div>

    <div class="modal-footer">
        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Close</button>
        <button type="submit" class="btn btn-primary">
            <i class="ti tabler-check me-1"></i>Request Refund
        </button>
    </div>
</form>
