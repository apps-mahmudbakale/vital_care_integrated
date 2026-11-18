<div class="modal-header">
    <h5 class="modal-title" id="modalTitle">Billing Details #{{ $ref }}</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body">
    <div class="row mb-4">
        <div class="col-sm-6">
            <h6 class="mb-1">Payer:</h6>
            @if($billing->patient)
                <p class="mb-1 fw-bold">{{ $billing->patient->user->firstname }} {{ $billing->patient->user->lastname }}</p>
                <p class="mb-1 text-muted">{{ $billing->patient->hospital_no }}</p>
            @else
                <p class="text-muted">Unknown</p>
            @endif
        </div>
        <div class="col-sm-6 text-sm-end">
            <h6 class="mb-1">Date:</h6>
            <p class="mb-1">{{ $billing->created_at->format('d M Y, h:i A') }}</p>
            <div>
                @if(in_array($billing->status, ['paid', 'void']))
                    <span class="badge bg-label-success">Paid</span>
                @else
                    <span class="badge bg-label-warning">Unpaid</span>
                @endif
            </div>
        </div>
    </div>

    <div class="table-responsive border rounded mb-3">
        <table class="table table-striped mb-0">
            <thead class="table-light">
                <tr>
                    <th width="30">
                        <input class="form-check-input" type="checkbox" id="show-select-all" checked>
                    </th>
                    <th class="fw-bold">Service Description</th>
                    <th class="text-center fw-bold">Qty</th>
                    <th class="text-end fw-bold">Amount</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $items = \App\Models\Billing::where('bill_ref', $ref)->get();
                @endphp
                @foreach($items as $item)
                <tr>
                    <td>
                        @if(!in_array($item->status, ['paid', 'void']))
                        <input class="form-check-input show-item-checkbox" 
                            type="checkbox" 
                            value="{{ $item->id }}" 
                            checked>
                        @endif
                    </td>
                    <td>{{ $item->service }}</td>
                    <td class="text-center">{{ $item->quantity }}</td>
                    <td class="text-end">₦ {{ number_format($item->amount, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
            <tfoot class="table-light">
                <tr>
                    <td colspan="3" class="text-end fw-bold">Total Amount:</td>
                    <td class="text-end fw-bold">₦ <span id="show-total-display">{{ number_format($amount, 2) }}</span></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
<div class="modal-footer">
    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Close</button>
    <button type="button" class="btn btn-success" id="pay-selected-show-btn" data-url="{{ route('app.billing.payment_form', $ref) }}?items={{ $items->filter(fn ($i) => !in_array($i->status, ['paid', 'void']))->pluck('id')->implode(',') }}" data-bs-toggle="modal" data-bs-target="#global-modal">
        <i class="ti tabler-credit-card me-1"></i> Pay Selected
    </button>
    <a href="{{ route('app.billing.receipt', $ref) }}" target="_blank" class="btn btn-primary">
        <i class="ti tabler-printer me-1"></i> Print Receipt
    </a>
</div>

<script>
    (function() {
        const checkboxes = document.querySelectorAll('.show-item-checkbox');
        const selectAll = document.getElementById('show-select-all');
        const payBtn = document.getElementById('pay-selected-show-btn');
        const baseUrl = "{{ route('app.billing.payment_form', $ref) }}";

        function updateShowPayBtn() {
            const selectedIds = Array.from(checkboxes).filter(cb => cb.checked).map(cb => cb.value);
            if (selectedIds.length > 0) {
                payBtn.disabled = false;
                payBtn.style.display = 'inline-block';
                payBtn.setAttribute('data-url', baseUrl + '?items=' + selectedIds.join(','));
            } else {
                payBtn.disabled = true;
                payBtn.style.display = 'none';
            }
        }

        if (selectAll) {
            selectAll.addEventListener('change', function() {
                checkboxes.forEach(cb => cb.checked = this.checked);
                updateShowPayBtn();
            });
        }

        checkboxes.forEach(cb => {
            cb.addEventListener('change', function() {
                updateShowPayBtn();
                if (!this.checked && selectAll) selectAll.checked = false;
                if (selectAll && document.querySelectorAll('.show-item-checkbox:checked').length === checkboxes.length) selectAll.checked = true;
            });
        });
    })();
</script>
