<div class="modal-header">
    <h5 class="modal-title">Fill Prescription Batch @if($items->count() > 1) - Ref: {{ $drugRequest->bill_ref }} @endif</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<form action="{{ route('app.drug-requests.dispense', $drugRequest->id) }}" method="POST">
    @csrf
    <div class="modal-body">
        <div class="alert alert-info d-flex align-items-center mb-4" role="alert">
            <span class="alert-icon text-info me-2">
                <i class="ti tabler-info-circle icon-base"></i>
            </span>
            <div>
                Confirm drug dispensation for <strong>{{ $drugRequest->patient->user->FullName() }}</strong>.
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered">
                <thead class="bg-light">
                    <tr>
                        <th width="35%">Medication / Qty</th>
                        <th width="40%">Batch Selection</th>
                        <th width="25%">Action / Notes</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($items as $index => $item)
                    <tr>
                        <td>
                            <input type="hidden" name="items[{{ $index }}][request_id]" value="{{ $item->id }}">
                            <div class="fw-bold">
                                @if($item->generic)
                                    {{ $item->generic->name }}
                                @elseif($item->drug)
                                    {{ $item->drug->name }}
                                @endif
                            </div>
                            @if($item->drug && $item->generic)
                                <small class="text-muted d-block">Brand: {{ $item->drug->name }}</small>
                            @endif
                            <div class="mt-1">
                                <div class="input-group input-group-sm mb-1" style="max-width: 150px;">
                                    <span class="input-group-text">Qty</span>
                                    <input type="number" 
                                        name="items[{{ $index }}][quantity]" 
                                        id="requested-qty-{{ $index }}" 
                                        value="{{ $item->quantity }}" 
                                        class="form-control qty-input" 
                                        data-index="{{ $index }}"
                                        min="1"
                                        required>
                                </div>
                                <span class="badge bg-label-secondary">Prescribed: {{ $item->quantity }}</span>
                                <span class="badge bg-label-success">₦{{ number_format($item->price, 2) }}</span>
                            </div>
                        </td>
                        <td>
                            <select name="items[{{ $index }}][batch_id]" 
                                id="batch-select-{{ $index }}" 
                                class="form-select form-select-sm batch-selector" 
                                data-index="{{ $index }}"
                                required>
                                <option value="" data-qty="0">Choose batch...</option>
                                @foreach($item->batches as $batch)
                                <option value="{{ $batch->id }}" data-qty="{{ $batch->quantity }}">
                                    {{ $batch->batch_number }} ({{ $batch->quantity }}) | Exp: {{ \Carbon\Carbon::parse($batch->expiry_date)->format('M Y') }}
                                </option>
                                @endforeach
                            </select>
                            <div id="stock-alert-{{ $index }}" class="mt-1 text-danger small fw-bold" style="display: none;">
                                <i class="ti tabler-alert-circle icon-xs"></i> Insufficient Stock (<span id="avail-qty-{{ $index }}">0</span> available)
                            </div>
                        </td>
                        <td>
                            <select name="items[{{ $index }}][status]" class="form-select form-select-sm mb-2 status-selector" data-index="{{ $index }}" required>
                                <option value="dispensed">Dispense</option>
                                <option value="cancelled">Cancel</option>
                                <option value="pending">Keep Pending</option>
                            </select>
                            <textarea name="items[{{ $index }}][notes]" class="form-control form-control-sm" rows="1" placeholder="Notes...">{{ $item->notes }}</textarea>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if(!$drugRequest->isPaid())
        <div class="alert alert-warning mt-4 mb-0 d-flex align-items-center" role="alert">
            <span class="alert-icon text-warning me-2">
                <i class="ti tabler-alert-triangle icon-base"></i>
            </span>
            <div>
                <strong>Warning:</strong> Payment has not been confirmed for these requests.
            </div>
        </div>
        @else
        <div class="alert alert-success mt-4 mb-0 d-flex align-items-center" role="alert">
            <span class="alert-icon text-success me-2">
                <i class="ti tabler-check icon-base"></i>
            </span>
            <div>
                <strong>Confirmed:</strong> Payment verification complete.
            </div>
        </div>
        @endif
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Close</button>
        <button type="submit" class="btn btn-primary">Process All Selections</button>
    </div>
</form>

<script>
    (function() {
        function validateStock(index) {
            const batchSelect = document.getElementById('batch-select-' + index);
            const qtyInput = document.getElementById('requested-qty-' + index);
            const alertEl = document.getElementById('stock-alert-' + index);
            const availQtyEl = document.getElementById('avail-qty-' + index);

            if (!batchSelect || !qtyInput) return;

            const selectedOption = batchSelect.options[batchSelect.selectedIndex];
            const availableQty = parseInt(selectedOption.getAttribute('data-qty') || 0);
            const requestedQty = parseInt(qtyInput.value || 0);

            if (batchSelect.value && availableQty < requestedQty) {
                availQtyEl.textContent = availableQty;
                alertEl.style.display = 'block';
            } else {
                alertEl.style.display = 'none';
            }
        }

        document.querySelectorAll('.batch-selector').forEach(select => {
            select.addEventListener('change', function() {
                validateStock(this.getAttribute('data-index'));
            });
        });

        document.querySelectorAll('.qty-input').forEach(input => {
            input.addEventListener('input', function() {
                validateStock(this.getAttribute('data-index'));
            });
        });

        document.querySelectorAll('.status-selector').forEach(select => {
            select.addEventListener('change', function() {
                const index = this.getAttribute('data-index');
                const batchSelect = document.getElementById('batch-select-' + index);
                const qtyInput = document.getElementById('requested-qty-' + index);

                if (this.value !== 'dispensed') {
                    batchSelect.removeAttribute('required');
                    batchSelect.disabled = true;
                    qtyInput.disabled = true;
                } else {
                    batchSelect.setAttribute('required', 'required');
                    batchSelect.disabled = false;
                    qtyInput.disabled = false;
                }
            });
        });
    })();
</script>
