@php
    $action = $billActions['action'];
    $extra = array_filter([
        'mode' => $billActions['mode'] ?? 'patient',
        'patient_id' => $billActions['patient_id'] ?? null,
        'admission_id' => $billActions['admission_id'] ?? null,
    ]);

    // Patient's active insurance plan — used to offer "Transfer to Payer" on
    // self-pay charges whose service the plan covers.
    $transferPatient = !empty($billActions['patient_id'])
        ? \App\Models\Patient::find($billActions['patient_id'])
        : null;
    $transferPlan = $transferPatient
        ? app(\App\Services\Billing\BillingService::class)->activePlanFor($transferPatient)
        : null;
    $transferPlan = ($transferPlan && $transferPlan->is_insurance) ? $transferPlan : null;
    $coverageCache = [];
@endphp

<div class="card-header">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="d-flex align-items-center flex-wrap gap-2">
            <form method="GET" action="{{ $action }}" class="d-flex align-items-center flex-wrap gap-2" id="patient-bills-filter">
                @foreach($extra as $name => $value)
                    <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                @endforeach
                <input type="hidden" name="start" value="{{ request('start') }}">
                <input type="hidden" name="stop" value="{{ request('stop') }}">

                <select name="type" class="form-select form-select-sm" style="width: 10rem;" title="Transaction Type">
                    <option value="">- Any -</option>
                    <option value="credit" @selected(request('type') === 'credit')>CHARGE</option>
                    <option value="debit" @selected(request('type') === 'debit')>PAYMENT</option>
                    <option value="reversal" @selected(request('type') === 'reversal')>REVERSAL</option>
                    <option value="refund" @selected(request('type') === 'refund')>REFUND</option>
                    <option value="discount" @selected(request('type') === 'discount')>DISCOUNT</option>
                    <option value="insurance-credit" @selected(request('type') === 'insurance-credit')>INSURANCE CHARGE</option>
                    <option value="insurance-debit" @selected(request('type') === 'insurance-debit')>INSURANCE PAYMENT</option>
                </select>

                <select name="payer" class="form-select form-select-sm" style="width: 10rem;" title="Payer">
                    <option value="">All Payers</option>
                    @foreach($billActions['payers'] as $payer)
                        <option value="{{ $payer['value'] }}" @selected((string) request('payer') === (string) $payer['value'])>{{ $payer['label'] }}</option>
                    @endforeach
                </select>

                <select name="category" class="form-select form-select-sm" style="width: 10rem;" title="Service Category">
                    <option value="">All Categories</option>
                    @foreach($billActions['categories'] as $category)
                        <option value="{{ $category['value'] }}" @selected(request('category') === $category['value'])>{{ $category['label'] }}</option>
                    @endforeach
                </select>

                <select name="status" class="form-select form-select-sm" style="width: 10rem;" title="Payment Status">
                    <option value="">Unpaid &amp; part paid</option>
                    <option value="all" @selected(request('status') === 'all')>All statuses</option>
                    <option value="unpaid" @selected(request('status') === 'unpaid')>Unpaid</option>
                    <option value="paid" @selected(request('status') === 'paid')>Paid</option>
                    <option value="void" @selected(request('status') === 'void')>Cancelled</option>
                </select>

                <a href="{{ $action }}?{{ http_build_query($extra) }}#bills" class="btn btn-sm btn-icon btn-label-secondary" title="Clear Filters">
                    <i class="ti tabler-x"></i>
                </a>
            </form>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ request()->fullUrl() }}#bills" class="btn btn-sm btn-icon btn-label-secondary" title="Refresh">
                <i class="ti tabler-refresh"></i>
            </a>
            @if(!empty($billActions['patient_id']))
                <a href="javascript:void(0)"
                   data-url="{{ route('app.patients.invoices', $billActions['patient_id']) }}{{ $billActions['admission_id'] ? '?admission_id=' . $billActions['admission_id'] : '' }}"
                   class="btn btn-sm btn-label-secondary" data-bs-toggle="modal" data-bs-target="#global-modal">
                    <i class="ti tabler-file-invoice me-1"></i> Invoices
                </a>
            @endif
            @if(!empty($billActions['patient_id']))
                <a href="javascript:void(0)"
                   data-url="{{ route('app.patients.misc-charge', $billActions['patient_id']) }}{{ $billActions['admission_id'] ? '?admission_id=' . $billActions['admission_id'] : '' }}"
                   class="btn btn-sm btn-label-primary" data-bs-toggle="modal" data-bs-target="#global-modal">
                    <i class="ti tabler-plus me-1"></i> Misc Charge
                </a>
            @endif
        </div>
    </div>
</div>

<div class="table-responsive">
    <table class="table table-hover" id="patient-billing-table">
        <thead>
            <tr>
                <th>
                    <div class="dropdown">
                            <button type="button"
                                    class="btn btn-sm p-0 border-0 bg-transparent dropdown-toggle dropdown-toggle-split"
                                    data-bs-toggle="dropdown"
                                    aria-expanded="false"
                                    aria-label="Bulk action options">
                            </button>
                            <ul class="dropdown-menu">
                                <li>
                                    <a class="dropdown-item" href="javascript:void(0);" id="patient-item-select-all">
                                        <i class="ti tabler-checks me-1"></i> Select all
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item" href="javascript:void(0);" id="patient-item-unselect-all">
                                        <i class="ti tabler-square me-1"></i> Unselect all
                                    </a>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <button type="button" class="dropdown-item" id="patient-pay-selected-item" disabled
                                            data-bs-toggle="modal" data-bs-target="#global-modal">
                                        <i class="ti tabler-credit-card me-1"></i> <span class="pay-label">Pay selected bills</span>
                                    </button>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <a class="dropdown-item disabled" href="javascript:void(0);" id="patient-receipt-selected-item" target="_blank">
                                        <i class="ti tabler-printer me-1"></i> <span class="receipt-label">Print receipt</span>
                                    </a>
                                </li>
                            </ul>
                        </div>
                </th>
                <th width="110">
                    <div class="d-flex align-items-center gap-1">
                        <input class="form-check-input mt-0" type="checkbox" id="select-all-patient-billing" title="Select / deselect all">
                    </div>
                </th>
                <th>Date</th>
                <th>Type</th>
                <th>Service</th>
                <th class="text-end">Qty</th>
                <th class="text-end">Amount</th>
                <th>Payer</th>
                <th>Status</th>
                <th width="50"></th>
            </tr>
        </thead>
        <tbody class="table-border-bottom-0">
            @forelse($billings as $entry)
                @php
                    [$typeLabel, $typeColor] = match ($entry->txnType) {
                        'credit' => ['Charge', 'secondary'],
                        'insurance-credit' => ['Ins. Charge', 'info'],
                        'reversal' => ['Reversal', 'danger'],
                        'discount' => ['Discount', 'warning'],
                        'debit' => ['Payment', 'success'],
                        'refund' => ['Refund', 'info'],
                        'insurance-debit' => ['Ins. Payment', 'primary'],
                        default => [\Illuminate\Support\Str::headline($entry->txnType), 'secondary'],
                    };
                @endphp
                @if($entry->kind === 'charge')
                    @php
                        $billing = $entry->billing;
                        $settled = $entry->settled;

                        $canTransferPayer = false;
                        if ($transferPlan && !$settled && $billing->service_item_id) {
                            $covKey = $billing->service_item_id . ':' . $transferPlan->id;
                            if (!array_key_exists($covKey, $coverageCache)) {
                                $coverageCache[$covKey] = \App\Models\ServiceItemCost::coveredFor(
                                    $billing->service_item_id, $transferPlan->id
                                ) !== null;
                            }
                            $canTransferPayer = $coverageCache[$covKey] && !($entry->isInsurance && $billing->plan_id);
                        }
                    @endphp
                    <tr>
                        <td></td>
                        <td>
                            <input class="form-check-input patient-billing-checkbox" type="checkbox" value="{{ $billing->id }}"
                                   data-ref="{{ $billing->bill_ref }}" data-amount="{{ $settled ? 0 : $entry->outstanding }}"
                                   data-status="{{ $settled ? 1 : 0 }}">
                        </td>
                        <td>{{ $entry->date->format('d M Y') }}</td>
                        <td>
                            <span class="badge bg-label-{{ $typeColor }}">{{ $typeLabel }}</span>
                            @if($entry->hasDiscount)
                                <span class="badge bg-label-warning">Discount</span>
                            @endif
                        </td>
                        <td>
                            {{ \Illuminate\Support\Str::limit($entry->description, 32) }}
                            @if($billing->admission_id)
                                <div class="small text-muted">Admission #{{ $billing->admission?->admission_no ?? $billing->admission_id }}</div>
                            @endif
                        </td>
                        <td class="text-end">{{ $entry->quantity }}</td>
                        <td class="text-end fw-semibold">₦{{ number_format($settled ? 0 : $entry->outstanding, 2) }}</td>
                        <td>
                            @if($entry->isInsurance && $entry->planName)
                                <span class="badge bg-label-info">{{ $entry->planName }}</span>
                            @else
                                <span class="badge bg-label-secondary">Self pay</span>
                            @endif
                        </td>
                        <td><span class="badge bg-label-{{ $entry->statusColor }}">{{ $entry->statusLabel }}</span></td>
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
                                    @if($entry->isInsurance && $billing->plan_id && $billing->plan?->is_insurance)
                                        <a class="dropdown-item" href="javascript:void(0);"
                                           data-url="{{ route('app.insurance.authorize', $billing) }}"
                                           data-bs-toggle="modal" data-bs-target="#global-modal" data-size="lg">
                                            <i class="ti tabler-arrows-exchange me-1"></i> Transfer to sponsor
                                        </a>
                                    @endif
                                    @if($canTransferPayer)
                                        <a class="dropdown-item" href="javascript:void(0);"
                                           data-url="{{ route('app.insurance.authorize', $billing) }}"
                                           data-bs-toggle="modal" data-bs-target="#global-modal" data-size="lg">
                                            <i class="ti tabler-arrows-exchange me-1"></i> Transfer to {{ $transferPlan->name }}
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
                @else
                    <tr>
                        <td>
                            <input class="form-check-input patient-billing-checkbox" type="checkbox"
                                   value="{{ $entry->billingId ?? $entry->paymentId }}"
                                   data-ref="{{ $entry->billRef ?? ('payment-' . $entry->paymentId) }}"
                                   data-amount="0" data-status="1">
                        </td>
                        <td>{{ $entry->date->format('d M Y') }}</td>
                        <td><span class="badge bg-label-{{ $typeColor }}">{{ $typeLabel }}</span></td>
                        <td>
                            {{ \Illuminate\Support\Str::limit($entry->description, 32) }}
                            @if($entry->paymentMethod)
                                <div class="small text-muted">{{ $entry->paymentMethod }}</div>
                            @endif
                            @if($entry->billRef)
                                <div class="small text-muted">{{ $entry->billRef }}</div>
                            @endif
                        </td>
                        <td class="text-end">—</td>
                        <td class="text-end fw-semibold">
                            @if($entry->txnType === 'refund')
                                +₦{{ number_format(abs($entry->amount), 2) }}
                            @else
                                -₦{{ number_format(abs($entry->amount), 2) }}
                            @endif
                        </td>
                        <td>
                            @if($entry->isInsurance && $entry->planName)
                                <span class="badge bg-label-info">{{ $entry->planName }}</span>
                            @else
                                <span class="badge bg-label-secondary">Self pay</span>
                            @endif
                        </td>
                        <td><span class="badge bg-label-{{ $entry->statusColor }}">{{ $entry->statusLabel }}</span></td>
                        <td>
                            <div class="dropdown">
                                <button type="button" class="btn p-0 dropdown-toggle hide-arrow" data-bs-toggle="dropdown" aria-label="Payment actions">
                                    <i class="ti tabler-dots-vertical"></i>
                                </button>
                                <div class="dropdown-menu dropdown-menu-end">
                                    @if($entry->billRef)
                                        <a class="dropdown-item" href="{{ route('app.billing.receipt', $entry->billRef) }}" target="_blank">
                                            <i class="ti tabler-printer me-1"></i> Print Receipt
                                        </a>
                                        <a class="dropdown-item" href="javascript:void(0);"
                                           data-url="{{ route('app.billing.show', $entry->billRef) }}"
                                           data-bs-toggle="modal" data-bs-target="#global-modal">
                                            <i class="ti tabler-eye me-1"></i> View Bill
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </td>
                    </tr>
                @endif
            @empty
                <tr>
                    <td colspan="9" class="text-center py-5">
                        <div class="text-muted mb-2">No transactions match this filter.</div>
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
                const payItem = document.getElementById('patient-pay-selected-item');
                const receiptItem = document.getElementById('patient-receipt-selected-item');
                const selectAllItem = document.getElementById('patient-item-select-all');
                const unselectAllItem = document.getElementById('patient-item-unselect-all');
                if (!selectAll) return;

                const boxes = () => Array.from(document.querySelectorAll('.patient-billing-checkbox'));

                function money(v) { return (v || 0).toLocaleString('en-NG', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }

                function refresh() {
                    const checked = boxes().filter(b => b.checked);
                    const unpaid = checked.filter(b => b.dataset.status === '0');
                    const unpaidIds = unpaid.map(b => b.value);

                    if (payItem) {
                        const totalAmt = unpaid.reduce((sum, b) => sum + parseFloat(b.dataset.amount || 0), 0);
                        const label = payItem.querySelector('.pay-label');
                        if (label) label.textContent = 'Pay selected bills (' + unpaid.length + ') — ₦' + money(totalAmt);

                        let commonRef = null, multiRef = false;
                        unpaid.forEach(b => {
                            if (commonRef === null) commonRef = b.dataset.ref;
                            else if (commonRef !== b.dataset.ref) multiRef = true;
                        });
                        const ref = multiRef || !commonRef ? 'bulk' : encodeURIComponent(commonRef);
                        payItem.setAttribute('data-url', '{{ url('app/billing/payment') }}/' + ref + '?items=' + encodeURIComponent(unpaidIds.join(',')));
                        payItem.disabled = unpaidIds.length === 0;
                    }

                    const settled = checked.filter(b => b.dataset.status === '1');
                    const settledIds = settled.map(b => b.value).filter(v => v);
                    if (receiptItem) {
                        let sRef = null, sMulti = false;
                        settled.forEach(b => {
                            if (sRef === null) sRef = b.dataset.ref;
                            else if (sRef !== b.dataset.ref) sMulti = true;
                        });
                        const sRefEnc = sMulti || !sRef ? 'bulk' : encodeURIComponent(sRef);
                        const label = receiptItem.querySelector('.receipt-label');
                        if (label) label.textContent = 'Print receipt (' + settledIds.length + ')';
                        receiptItem.href = settledIds.length
                            ? '{{ url('app/billing/receipt') }}/' + sRefEnc + '?items=' + encodeURIComponent(settledIds.join(','))
                            : 'javascript:void(0);';
                        receiptItem.classList.toggle('disabled', settledIds.length === 0);
                    }

                    selectAll.checked = checked.length > 0 && checked.length === boxes().length;
                }

                selectAll.onchange = function () {
                    boxes().forEach(b => b.checked = selectAll.checked);
                    refresh();
                };
                if (selectAllItem) selectAllItem.onclick = function () {
                    boxes().forEach(b => b.checked = true);
                    refresh();
                };
                if (unselectAllItem) unselectAllItem.onclick = function () {
                    boxes().forEach(b => b.checked = false);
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
