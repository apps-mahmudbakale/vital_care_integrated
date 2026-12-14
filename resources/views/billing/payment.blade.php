<div class="modal-header">
    <h5 class="modal-title" id="modalTitle">Make Payment for Bill #{{ $ref }}</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<form action="{{ route('app.billing.process_payment') }}" method="POST" id="processPaymentForm">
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
                        <th class="text-end">Gross</th>
                        <th class="text-end">Covered</th>
                        <th class="text-end">Patient Pays</th>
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
                                data-amount="{{ $item->outstanding() }}"
                                checked>
                        </td>
                        <td>
                            <small class="fw-bold">{{ $item->service }}</small>
                            <div class="text-muted" style="font-size: 0.75rem;">
                                Qty: {{ $item->quantity }}
                                @if($item->plan)
                                    &middot; {{ $item->plan->name }}
                                    @if($item->co_pay_snapshot !== null && $item->co_pay_snapshot < 100)
                                        ({{ 100 - $item->co_pay_snapshot }}% covered)
                                    @endif
                                @endif
                            </div>
                        </td>
                        <td class="text-end">₦ {{ number_format($item->gross_amount ?? $item->payable_amount ?? $item->amount, 2) }}</td>
                        <td class="text-end text-success">₦ {{ number_format($item->covered_amount ?? 0, 2) }}</td>
                        <td class="text-end fw-bold">₦ {{ number_format($item->outstanding(), 2) }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mb-3" id="cashpoint-wrapper">
            <label for="cashpoint" class="form-label">Cash Point</label>
            <select id="cashpoint" name="cashpoint_id" class="form-select" required>
                <option value="">Select Cash Point</option>
                @foreach(\App\Models\CashPoint::all() as $point)
                <option value="{{ $point->id }}">{{ $point->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="mb-3">
            <label for="payment_method" class="form-label">Payment Method</label>
            <select id="payment_method" name="payment_method" class="form-select" required>
                <option value="">Select Method</option>
                @foreach(\App\Models\PaymentMethod::all() as $method)
                <option value="{{ $method->id }}" data-name="{{ strtolower($method->name) }}">{{ $method->name }}</option>
                @endforeach
                <option value="wallet" data-name="wallet" data-balance="{{ $walletBalance }}">
                    Wallet (Balance: ₦{{ number_format($walletBalance, 2) }})
                </option>
                @if(($creditAvailable ?? 0) > 0)
                <option value="credit" data-name="credit" data-credit="{{ $creditAvailable }}"
                    data-expiry="{{ $creditExpiry ? $creditExpiry->format('d M Y') : '' }}">
                    Credit (Available: ₦{{ number_format($creditAvailable, 2) }}{{ $creditExpiry ? ' · Expires ' . $creditExpiry->format('d M Y') : '' }})
                </option>
                @endif
            </select>
        </div>

        <div id="payment-notice" class="alert d-none mb-3">
            <i class="ti tabler-info-circle me-1"></i>
            <span id="payment-notice-text"></span>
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
    const selectAll      = document.getElementById('pay-select-all');
    const amountInput    = document.getElementById('amount_paid');
    const displayTotal   = document.getElementById('display-total');
    const methodSelect   = document.getElementById('payment_method');
    const notice         = document.getElementById('payment-notice');
    const noticeText     = document.getElementById('payment-notice-text');
    const cashpointWrap  = document.getElementById('cashpoint-wrapper');
    const cashpointSel   = document.getElementById('cashpoint');

    function fmt(n) { return Number(n).toLocaleString('en-NG', {minimumFractionDigits:2, maximumFractionDigits:2}); }

    function updateTotal() {
        let total = 0;
        itemCheckboxes.forEach(cb => { if (cb.checked) total += parseFloat(cb.dataset.amount || 0); });
        displayTotal.textContent = fmt(total);
        amountInput.value = total.toFixed(2);
        handleMethodChange();
    }

    selectAll.addEventListener('change', function() {
        itemCheckboxes.forEach(cb => cb.checked = this.checked);
        updateTotal();
    });
    itemCheckboxes.forEach(cb => {
        cb.addEventListener('change', function() {
            updateTotal();
            const allChecked = document.querySelectorAll('.pay-item-checkbox:checked').length === itemCheckboxes.length;
            selectAll.checked = allChecked;
        });
    });

    function handleMethodChange() {
        const selected = methodSelect.options[methodSelect.selectedIndex];
        const name     = selected?.dataset?.name || '';
        const total    = parseFloat(amountInput.value || 0);

        notice.className = 'alert d-none mb-3';

        if (name === 'wallet') {
            cashpointWrap.style.display = 'none';
            cashpointSel.removeAttribute('required');
            const balance = parseFloat(selected.dataset.balance || 0);
            if (balance < total) {
                noticeText.textContent = `Insufficient wallet balance. Balance: ₦${fmt(balance)} — Required: ₦${fmt(total)}`;
                notice.className = 'alert alert-warning mb-3';
            } else {
                noticeText.textContent = `₦${fmt(total)} will be deducted from wallet.`;
                notice.className = 'alert alert-info mb-3';
            }
        } else if (name === 'credit') {
            cashpointWrap.style.display = 'none';
            cashpointSel.removeAttribute('required');
            const available = parseFloat(selected.dataset.credit || 0);
            const expiry    = selected.dataset.expiry || '';
            if (available < total) {
                noticeText.textContent = `Insufficient credit. Available: ₦${fmt(available)} — Required: ₦${fmt(total)}`;
                notice.className = 'alert alert-warning mb-3';
            } else {
                noticeText.textContent = `₦${fmt(total)} will be charged to patient credit.${expiry ? ' Credit expires ' + expiry + '.' : ''}`;
                notice.className = 'alert alert-warning mb-3';
            }
        } else {
            cashpointWrap.style.display = '';
            cashpointSel.setAttribute('required', 'required');
        }
    }

    methodSelect?.addEventListener('change', handleMethodChange);
})();
</script>

<script>
(function() {
    const form = document.getElementById('processPaymentForm');
    if (!form) return;

    form.addEventListener('submit', function(e) {
        e.preventDefault();

        const submitBtn = form.querySelector('[type="submit"]');
        const originalHtml = submitBtn ? submitBtn.innerHTML : '';
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Processing…';
        }

        fetch(form.action, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
            },
            body: new FormData(form),
        })
        .then(r => r.json().then(d => ({ ok: r.ok, data: d })))
        .then(({ ok, data }) => {
            if (ok && data.receipt_url) {
                const receiptWindow = window.open(data.receipt_url, '_blank');
                if (!receiptWindow) {
                    // Popup blocked — fall back to navigating this tab.
                    window.location.href = data.receipt_url;
                    return;
                }
                window.location.reload();
                return;
            }

            const msg = (data.errors ? Object.values(data.errors).flat().join(' ') : null)
                      || data.message || 'Payment failed. Please try again.';
            const notice = document.getElementById('payment-notice');
            const noticeText = document.getElementById('payment-notice-text');
            if (notice && noticeText) {
                noticeText.textContent = msg;
                notice.className = 'alert alert-danger mb-3';
            } else {
                alert(msg);
            }
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalHtml;
            }
        })
        .catch(() => {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalHtml;
            }
            alert('Payment failed. Please try again.');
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
