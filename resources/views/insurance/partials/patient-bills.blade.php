@php
    $action = $billActions['action'];
    $extra = array_filter([
        'mode' => $billActions['mode'] ?? 'patient',
        'patient_id' => $billActions['patient_id'] ?? null,
        'admission_id' => $billActions['admission_id'] ?? null,
    ]);
@endphp

<div class="card-header">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="d-flex align-items-center flex-wrap gap-2">
            <div id="patient-bulk-actions" style="display: none; gap: 5px;">
                <button type="button" class="btn btn-primary" id="patient-pay-selected-btn" data-bs-toggle="modal" data-bs-target="#global-modal">
                    <i class="ti tabler-credit-card me-1"></i> Pay Selected (<span id="patient-selected-count">0</span>) - ₦<span id="patient-selected-total">0.00</span>
                </button>
                <a href="#" target="_blank" class="btn btn-secondary" id="patient-print-receipt-btn" style="display: none;">
                    <i class="ti tabler-printer me-1"></i> Print Receipt
                </a>
                <a href="#" target="_blank" class="btn btn-info" id="patient-print-invoice-btn" style="display: none;">
                    <i class="ti tabler-file-invoice me-1"></i> Print Invoice
                </a>
            </div>

            <form method="GET" action="{{ $action }}" class="d-flex align-items-center flex-wrap gap-2" id="patient-bills-filter">
                @foreach($extra as $name => $value)
                    <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                @endforeach
                <input type="hidden" name="start" value="{{ request('start') }}">
                <input type="hidden" name="stop" value="{{ request('stop') }}">

                <select name="type" class="form-select form-select-sm" style="width: auto;" title="Transaction Type">
                    <option value="">All Types</option>
                    <option value="insurance" @selected(request('type') === 'insurance')>Insurance</option>
                    <option value="self_pay" @selected(request('type') === 'self_pay')>Self Pay</option>
                </select>

                <select name="payer" class="form-select form-select-sm" style="width: auto;" title="Payer">
                    <option value="">All Payers</option>
                    <option value="self" @selected(request('payer') === 'self')>Self Pay</option>
                    @foreach($billActions['plans'] as $plan)
                        <option value="{{ $plan->id }}" @selected((string) request('payer') === (string) $plan->id)>{{ $plan->name }}</option>
                    @endforeach
                </select>

                <select name="category" class="form-select form-select-sm" style="width: auto;" title="Service Category">
                    <option value="">All Categories</option>
                    @foreach($billActions['categories'] as $category)
                        <option value="{{ $category['value'] }}" @selected(request('category') === $category['value'])>{{ $category['label'] }}</option>
                    @endforeach
                </select>

                <select name="status" class="form-select form-select-sm" style="width: auto;" title="Payment Status">
                    <option value="">Unpaid &amp; part paid</option>
                    <option value="unpaid" @selected(request('status') === 'unpaid')>Unpaid</option>
                    <option value="paid" @selected(request('status') === 'paid')>Paid</option>
                    <option value="void" @selected(request('status') === 'void')>Cancelled</option>
                </select>
            </form>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ request()->fullUrl() }}#bills" class="btn btn-sm btn-icon btn-label-secondary" title="Refresh">
                <i class="ti tabler-refresh"></i>
            </a>
            <a href="{{ route('app.billing.index') }}" target="_blank" class="btn btn-sm btn-label-secondary">
                <i class="ti tabler-file-invoice me-1"></i> Invoices
            </a>
            <div class="dropdown">
                <button type="button" class="btn btn-sm btn-label-secondary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="ti tabler-dots me-1"></i> Misc
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    @if(!empty($billActions['patient_id']))
                        <li>
                            <a class="dropdown-item" href="{{ route('app.patients.wallet.transactions', $billActions['patient_id']) }}">
                                <i class="ti tabler-wallet me-1"></i> Wallet Transactions
                            </a>
                        </li>
                    @endif
                    <li>
                        <a class="dropdown-item" href="{{ $action }}?{{ http_build_query($extra) }}#bills">
                            <i class="ti tabler-x me-1"></i> Clear Filters
                        </a>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <a class="dropdown-item" href="javascript:void(0)" onclick="window.print()">
                            <i class="ti tabler-printer me-1"></i> Print Page
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>

<div class="table-responsive text-nowrap">
    <table class="table table-hover" id="patient-billing-table">
        <thead>
            <tr>
                <th width="30">
                    <input class="form-check-input" type="checkbox" id="select-all-patient-billing">
                </th>
                <th>Date</th>
                <th>Service</th>
                <th class="text-end">Qty</th>
                <th class="text-end">Amount</th>
                <th>Payer</th>
                <th>Status</th>
                <th width="50"></th>
            </tr>
        </thead>
        <tbody class="table-border-bottom-0">
            @forelse($billings as $billing)
                @php
                    $settled = in_array($billing->status, ['paid', 'void'], true) || $billing->isSettled();
                    $badge = match ($billing->status) {
                        'paid' => ['success', 'Paid'],
                        'partially_paid' => ['info', 'Part Paid'],
                        'void' => ['secondary', 'Cancelled'],
                        default => ['warning', 'Unpaid'],
                    };
                @endphp
                <tr>
                    <td>
                        <input class="form-check-input patient-billing-checkbox" type="checkbox" value="{{ $billing->id }}"
                               data-ref="{{ $billing->bill_ref }}" data-amount="{{ $settled ? 0 : $billing->outstanding() }}"
                               data-status="{{ $settled ? 1 : 0 }}">
                    </td>
                    <td>{{ $billing->created_at->format('d M Y') }}</td>
                    <td>
                        {{ \Illuminate\Support\Str::limit($billing->service, 32) }}
                        @if($billing->admission_id)
                            <div class="small text-muted">Admission #{{ $billing->admission?->admission_no ?? $billing->admission_id }}</div>
                        @endif
                    </td>
                    <td class="text-end">{{ $billing->quantity }}</td>
                    <td class="text-end fw-semibold">₦{{ number_format($settled ? 0 : $billing->outstanding(), 2) }}</td>
                    <td>
                        @if($billing->is_insurance_bill && $billing->plan)
                            <span class="badge bg-label-info">{{ $billing->plan->name }}</span>
                        @else
                            <span class="badge bg-label-secondary">Self pay</span>
                        @endif
                    </td>
                    <td><span class="badge bg-label-{{ $badge[0] }}">{{ $badge[1] }}</span></td>
                    <td>
                        <div class="dropdown">
                            <button type="button" class="btn p-0 dropdown-toggle hide-arrow" data-bs-toggle="dropdown" aria-label="Bill actions">
                                <i class="ti tabler-dots-vertical"></i>
                            </button>
                            <div class="dropdown-menu dropdown-menu-end">
                                @if($billing->bill_ref)
                                    <a class="dropdown-item" href="javascript:void(0);"
                                       data-url="{{ route('app.billing.show', $billing->bill_ref) }}"
                                       data-bs-toggle="modal" data-bs-target="#global-modal">
                                        <i class="ti tabler-eye me-1"></i> View Details
                                    </a>
                                @endif
                                @if($billing->is_insurance_bill && $billing->plan_id)
                                    <a class="dropdown-item" href="javascript:void(0);"
                                       data-url="{{ route('app.insurance.authorize', $billing) }}"
                                       data-bs-toggle="modal" data-bs-target="#global-modal" data-size="lg">
                                        <i class="ti tabler-arrows-exchange me-1"></i> Transfer to sponsor
                                    </a>
                                @endif
                                @if(!$settled)
                                    <a class="dropdown-item" href="javascript:void(0);"
                                       data-url="{{ route('app.billing.payment_form', $billing->bill_ref) }}?items={{ $billing->id }}"
                                       data-bs-toggle="modal" data-bs-target="#global-modal">
                                        <i class="ti tabler-credit-card me-1"></i> Make Payment
                                    </a>
                                @elseif($billing->bill_ref)
                                    <a class="dropdown-item" href="{{ route('app.billing.receipt', $billing->bill_ref) }}" target="_blank">
                                        <i class="ti tabler-printer me-1"></i> Print Receipt
                                    </a>
                                @endif
                            </div>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="text-center py-5">
                        <div class="text-muted mb-2">No bills match this filter.</div>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if($billings->hasPages())
    <div class="card-footer">
        {{ $billings->links() }}
    </div>
@endif

@once
    @push('scripts')
    <script>
        (function () {
            function wire() {
                const selectAll = document.getElementById('select-all-patient-billing');
                const bulk = document.getElementById('patient-bulk-actions');
                const count = document.getElementById('patient-selected-count');
                const total = document.getElementById('patient-selected-total');
                const payBtn = document.getElementById('patient-pay-selected-btn');
                const receiptBtn = document.getElementById('patient-print-receipt-btn');
                const invoiceBtn = document.getElementById('patient-print-invoice-btn');
                if (!selectAll) return;

                const boxes = () => Array.from(document.querySelectorAll('.patient-billing-checkbox'));

                function money(v) { return (v || 0).toLocaleString('en-NG', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }

                function refresh() {
                    const checked = boxes().filter(b => b.checked);
                    bulk.style.display = checked.length ? 'flex' : 'none';
                    count.textContent = checked.length;

                    const unpaid = checked.filter(b => b.dataset.status === '0');
                    const paid = checked.filter(b => b.dataset.status === '1');
                    const ids = checked.map(b => b.value);
                    const unpaidIds = unpaid.map(b => b.value);
                    const paidIds = paid.map(b => b.value);

                    let commonRef = null, multiRef = false;
                    checked.forEach(b => {
                        if (commonRef === null) commonRef = b.dataset.ref;
                        else if (commonRef !== b.dataset.ref) multiRef = true;
                    });
                    const ref = multiRef || !commonRef ? 'bulk' : encodeURIComponent(commonRef);

                    payBtn.style.display = unpaidIds.length ? '' : 'none';
                    payBtn.setAttribute('data-url', '{{ url('app/billing/payment') }}/' + ref + '?items=' + encodeURIComponent(unpaidIds.join(',')));
                    total.textContent = money(unpaid.reduce((sum, b) => sum + parseFloat(b.dataset.amount || 0), 0));

                    receiptBtn.style.display = paidIds.length ? '' : 'none';
                    receiptBtn.setAttribute('href', '{{ url('app/billing/receipt') }}/' + ref + '?items=' + encodeURIComponent(paidIds.join(',')));

                    invoiceBtn.style.display = ids.length ? '' : 'none';
                    invoiceBtn.setAttribute('href', '{{ url('app/billing/invoice') }}/' + ref + '?items=' + encodeURIComponent(ids.join(',')));

                    selectAll.checked = checked.length > 0 && checked.length === boxes().length;
                }

                selectAll.onchange = function () {
                    boxes().forEach(b => b.checked = selectAll.checked);
                    refresh();
                };
                boxes().forEach(b => b.onchange = refresh);

                const filter = document.getElementById('patient-bills-filter');
                const applyFilter = function () {
                    const qs = new URLSearchParams(new FormData(filter)).toString();
                    window.location.href = filter.action + (qs ? '?' + qs : '') + '#bills';
                };
                if (filter) {
                    filter.querySelectorAll('select').forEach(select => select.onchange = applyFilter);
                    filter.addEventListener('submit', function (e) {
                        e.preventDefault();
                        applyFilter();
                    });
                }

                const range = document.getElementById('patient-bills-range');
                if (range && window.jQuery && jQuery.fn.daterangepicker) {
                    const form = filter;
                    jQuery(range).daterangepicker({
                        autoUpdateInput: false, autoApply: true, opens: 'left', drops: 'down', showDropdowns: true,
                        locale: { format: 'DD MMM YYYY', cancelLabel: 'Clear', separator: ' \u2013 ' }
                    });
                    jQuery(range).on('apply.daterangepicker', function (ev, picker) {
                        form.querySelector('[name="start"]').value = picker.startDate.format('YYYY-MM-DD');
                        form.querySelector('[name="stop"]').value = picker.endDate.format('YYYY-MM-DD');
                        form.querySelectorAll('select').forEach(s => s.disabled = false);
                        applyFilter();
                    });
                    jQuery(range).on('cancel.daterangepicker', function () {
                        form.querySelector('[name="start"]').value = '';
                        form.querySelector('[name="stop"]').value = '';
                        applyFilter();
                    });
                }

                refresh();
            }

            if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', wire);
            else wire();
            document.addEventListener('bills:filtered', wire);
        })();
    </script>
    @endpush
@endonce
