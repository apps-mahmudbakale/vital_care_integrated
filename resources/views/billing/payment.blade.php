<div class="modal-header">
    <h5 class="modal-title" id="modalTitle">Make Payment for Bill #{{ $ref }}</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<form action="{{ route('app.billing.process_payment') }}" method="POST">
    @csrf
    <div class="modal-body">
        <input type="hidden" name="bill_ref" value="{{ $ref }}">
        <div class="alert alert-info d-flex align-items-center mb-4" role="alert">
            <i class="ti tabler-info-circle me-2"></i>
            <div>
                Total Selected: <strong>₦ <span id="display-total">{{ number_format($amount, 2) }}</span></strong>
            </div>
        </div>

        <div class="table-responsive border rounded mb-3">
            <table class="table table-sm table-striped mb-0">
                <thead class="table-light">
                    <tr>
                        <th width="30">
                            <input class="form-check-input" type="checkbox" id="pay-select-all" checked>
                        </th>
                        <th>Service</th>
                        <th class="text-end">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($items as $item)
                    <tr>
                        <td>
                            <input class="form-check-input pay-item-checkbox" 
                                type="checkbox" 
                                name="billing_ids[]" 
                                value="{{ $item->id }}" 
                                data-amount="{{ $item->amount }}"
                                checked>
                        </td>
                        <td>
                            <small class="fw-bold">{{ $item->service }}</small>
                            <div class="text-muted" style="font-size: 0.75rem;">Qty: {{ $item->quantity }}</div>
                        </td>
                        <td class="text-end">₦ {{ number_format($item->amount, 2) }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mb-3">
            <label for="cashpoint" class="form-label">Cash Point</label>
            <select id="cashpoint" name="cashpoint_id" class="form-select" required>
                <option value="">Select Cash Point</option>
               @foreach(\App\Models\CashPoint::all() as $point)
               <option value="{{$point->id}}">{{$point->name}}</option>
               @endforeach
            </select>
        </div>

        <div class="mb-3">
            <label for="payment_method" class="form-label">Payment Method</label>
            <select id="payment_method" name="payment_method" class="form-select" required>
                <option value="">Select Method</option>
                @foreach(\App\Models\PaymentMethod::all() as $method)
                <option value="{{$method->id}}">{{$method->name}}</option>
                @endforeach
            </select>
        </div>
        <div class="mb-3">
            <label for="amount_paid" class="form-label">Total Payment Amount</label>
            <div class="input-group input-group-merge">
                <span class="input-group-text">₦</span>
                <input type="number" step="0.01" class="form-control" id="amount_paid" name="amount_paid" value="{{ $amount }}" readonly required>
            </div>
            <small class="text-muted">Amount is calculated automatically based on selected items.</small>
        </div>
        
        <div class="mb-3">
            <label for="notes" class="form-label">Notes (Optional)</label>
            <textarea class="form-control" id="notes" name="notes" rows="2" placeholder="Enter any payment details..."></textarea>
        </div>

<script>
    (function() {
        const itemCheckboxes = document.querySelectorAll('.pay-item-checkbox');
        const selectAll = document.getElementById('pay-select-all');
        const amountPaidInput = document.getElementById('amount_paid');
        const displayTotal = document.getElementById('display-total');

        function updateTotal() {
            let total = 0;
            itemCheckboxes.forEach(cb => {
                if (cb.checked) {
                    total += parseFloat(cb.getAttribute('data-amount') || 0);
                }
            });
            
            const formattedTotal = total.toLocaleString('en-NG', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            displayTotal.textContent = formattedTotal;
            amountPaidInput.value = total.toFixed(2);
        }

        selectAll.addEventListener('change', function() {
            itemCheckboxes.forEach(cb => cb.checked = this.checked);
            updateTotal();
        });

        itemCheckboxes.forEach(cb => {
            cb.addEventListener('change', function() {
                updateTotal();
                if (!this.checked) selectAll.checked = false;
                if (document.querySelectorAll('.pay-item-checkbox:checked').length === itemCheckboxes.length) selectAll.checked = true;
            });
        });
    })();
</script>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">
            <i class="ti tabler-credit-card me-1"></i> Process Payment
        </button>
    </div>
</form>
