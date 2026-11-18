<div class="modal-header">
    <div>
        <h5 class="modal-title mb-1">Receive Fee For Service</h5>
        <div class="small text-muted">{{ $plan->name }} &middot; outstanding ₦{{ number_format($balance, 2) }}</div>
    </div>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>

<form method="POST" action="{{ route('app.billing.sponsors.payment.store', $plan) }}" data-modal-form>
    @csrf
    <div class="modal-body">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="fs-amount">Amount</label>
                <div class="input-group">
                    <span class="input-group-text">₦</span>
                    <input type="number" step="0.01" min="0.01" name="amount" id="fs-amount" class="form-control" required
                           value="{{ number_format($balance, 2, '.', '') }}">
                </div>
                <div class="form-text">Remaining sponsor balance for this plan.</div>
            </div>

            <div class="col-md-6">
                <label class="form-label" for="fs-date">Date Received</label>
                <input type="date" name="received_at" id="fs-date" class="form-control" value="{{ now()->toDateString() }}">
            </div>

            <div class="col-md-6">
                <label class="form-label" for="fs-cashpoint">Cash Point</label>
                <select name="cashpoint_id" id="fs-cashpoint" class="form-select">
                    <option value="">—</option>
                    @foreach($cashpoints as $cashpoint)
                        <option value="{{ $cashpoint->id }}">{{ $cashpoint->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-6">
                <label class="form-label" for="fs-method">Payment Method</label>
                <select name="payment_method_id" id="fs-method" class="form-select">
                    <option value="">—</option>
                    @foreach($paymentMethods as $method)
                        <option value="{{ $method->id }}">{{ $method->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-6">
                <label class="form-label" for="fs-invoice">Against Invoice</label>
                <select name="invoice_id" id="fs-invoice" class="form-select">
                    <option value="">All outstanding bills</option>
                    @foreach($invoices as $invoice)
                        <option value="{{ $invoice->id }}">{{ $invoice->number }} — ₦{{ number_format($invoice->total, 2) }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-6">
                <label class="form-label" for="fs-reference">Reference</label>
                <input type="text" name="reference" id="fs-reference" class="form-control" placeholder="Cheque / transfer reference">
            </div>

            <div class="col-12">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="is_capitation" value="1" id="fs-capitation">
                    <label class="form-check-label" for="fs-capitation">Payment for Capitation</label>
                </div>
                <div class="form-text">Capitation is not matched to individual bills; it reduces the sponsor balance only.</div>
            </div>

            <div class="col-12">
                <label class="form-label" for="fs-notes">Notes</label>
                <textarea name="notes" id="fs-notes" rows="2" class="form-control"></textarea>
            </div>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Close</button>
        <button type="submit" class="btn btn-primary">
            <i class="ti tabler-cash me-1"></i> Receive Fee For Service
        </button>
    </div>
</form>
