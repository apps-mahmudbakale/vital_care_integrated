{{--
  Shared insurance bill table + pagination. Swapped wholesale by the filter bar,
  so keep every piece of state inside this file.

  Expects: $billings, $mode, $filters, $isReview, $filterAction
--}}
@php
    $isReview = $isReview ?? false;
    $routePrefix = 'app.insurance.';
    $payUrl = function ($billing) {
        return route('app.billing.payment_form', $billing->bill_ref) . '?items=' . $billing->id;
    };
@endphp
<div id="bills-results">
    @if($billings->isEmpty())
        <div class="text-center py-5">
            <div class="avatar avatar-lg mx-auto mb-3">
                <span class="avatar-initial rounded bg-label-secondary"><i class="ti tabler-receipt-off icon-lg"></i></span>
            </div>
            <h6 class="mb-1">{{ $isReview ? 'Nothing waiting for review' : 'No insurance bills found' }}</h6>
            <p class="text-muted small mb-0">Adjust the filters above or create a new charge from a service desk.</p>
        </div>
    @else
        <div class="border-bottom py-2 px-3 d-flex align-items-center gap-2 flex-wrap" id="bulk-actions" style="display: none;">
            <span class="small text-muted"><span id="selected-count">0</span> selected</span>
            @if($isReview || auth()->user()->can('read-billing'))
                <button type="button" class="btn btn-sm btn-primary" id="bulk-approve">
                    <i class="ti tabler-circle-check me-1"></i> Approve selected
                </button>
            @endif
            @role('admin')
                <button type="button" class="btn btn-sm btn-label-danger" id="bulk-cancel">
                    <i class="ti tabler-ban me-1"></i> Cancel selected
                </button>
            @endrole
        </div>

        <div class="table-responsive text-nowrap">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th width="36"><input class="form-check-input" type="checkbox" id="select-all-bills"></th>
                        <th>Date</th>
                        <th>Service</th>
                        @unless($mode === \App\Services\Billing\BillQueryService::MODE_DEBTORS)
                            <th>Ref</th>
                        @endunless
                        <th>Insurance Plan</th>
                        <th>Patient</th>
                        <th class="text-end">Gross</th>
                        <th class="text-end">Covered</th>
                        <th class="text-end">Amount</th>
                        <th>Status</th>
                        <th width="50"></th>
                    </tr>
                </thead>
                <tbody class="table-border-bottom-0">
                    @foreach($billings as $billing)
                        @php
                            $patient = $billing->patient;
                            $patientName = trim(($patient?->user->firstname ?? '') . ' ' . ($patient?->user->lastname ?? ''));
                            $statusBadge = match ($billing->status) {
                                'paid' => ['success', 'Paid'],
                                'partially_paid' => ['info', 'Part Paid'],
                                'void' => ['secondary', 'Cancelled'],
                                default => $isReview ? ['warning', 'Awaiting Review'] : ['warning', 'Unpaid'],
                            };
                        @endphp
                        <tr>
                            <td>
                                <input class="form-check-input bill-checkbox" type="checkbox" value="{{ $billing->id }}"
                                       data-outstanding="{{ $billing->outstanding() }}">
                            </td>
                            <td>
                                <span class="fw-medium">{{ $billing->created_at->format('d M Y') }}</span>
                                <div class="small text-muted">{{ $billing->created_at->format('H:i') }}</div>
                            </td>
                            <td>
                                <span class="fw-medium">{{ \Illuminate\Support\Str::limit($billing->service, 34) }}</span>
                                @if($billing->admission_id)
                                    <div class="small text-muted">Admission #{{ $billing->admission?->admission_no ?? $billing->admission_id }}</div>
                                @endif
                            </td>
                            @unless($mode === \App\Services\Billing\BillQueryService::MODE_DEBTORS)
                                <td><small class="text-muted">{{ $billing->bill_ref }}</small></td>
                            @endunless
                            <td>
                                @if($billing->plan)
                                    <span class="badge bg-label-info">{{ $billing->plan->name }}</span>
                                    @if($billing->is_transferred)
                                        <div class="small text-muted mt-1"><i class="ti tabler-arrows-exchange me-1"></i>transferred</div>
                                    @endif
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                @if($patient)
                                    <div class="fw-medium">{{ $patientName ?: 'Unknown' }}</div>
                                    <div class="small text-muted">{{ $patient->hospital_no }}</div>
                                @else
                                    <span class="text-muted">Unknown</span>
                                @endif
                            </td>
                            <td class="text-end">₦{{ number_format($billing->gross_amount ?: $billing->amount, 2) }}</td>
                            <td class="text-end text-success">₦{{ number_format($billing->covered_amount, 2) }}</td>
                            <td class="text-end fw-semibold">₦{{ number_format($billing->outstanding(), 2) }}</td>
                            <td>
                                <span class="badge bg-label-{{ $statusBadge[0] }}">{{ $statusBadge[1] }}</span>
                                @if((float) $billing->written_off_amount > 0)
                                    <div class="small text-muted mt-1">written off ₦{{ number_format($billing->written_off_amount, 2) }}</div>
                                @endif
                            </td>
                            <td>
                                <div class="dropdown">
                                    <button type="button" class="btn p-0 dropdown-toggle hide-arrow" data-bs-toggle="dropdown" aria-label="Bill actions">
                                        <i class="ti tabler-dots-vertical"></i>
                                    </button>
                                    <div class="dropdown-menu dropdown-menu-end">
                                        @if($isReview)
                                            <a class="dropdown-item" href="javascript:void(0);"
                                               data-bs-toggle="modal" data-bs-target="#global-modal" data-size="lg"
                                               data-url="{{ route($routePrefix . 'authorize', $billing) }}">
                                                <i class="ti tabler-shield-check me-1"></i> Authorise / Transfer
                                            </a>
                                        @else
                                            <a class="dropdown-item" href="javascript:void(0);"
                                               data-bs-toggle="modal" data-bs-target="#global-modal" data-size="lg"
                                               data-url="{{ route($routePrefix . 'authorize', $billing) }}">
                                                <i class="ti tabler-arrows-exchange me-1"></i> Transfer Bill
                                            </a>
                                        @endif
                                        @if($billing->bill_ref)
                                            <a class="dropdown-item" href="javascript:void(0);"
                                               data-bs-toggle="modal" data-bs-target="#global-modal"
                                               data-url="{{ route('app.billing.show', $billing->bill_ref) }}">
                                                <i class="ti tabler-eye me-1"></i> View Details
                                            </a>
                                        @endif
                                        @if(!$billing->isSettled())
                                            <a class="dropdown-item" href="javascript:void(0);"
                                               data-bs-toggle="modal" data-bs-target="#global-modal"
                                               data-url="{{ $payUrl($billing) }}">
                                                <i class="ti tabler-credit-card me-1"></i> Patient Payment
                                            </a>
                                        @endif
                                        <div class="dropdown-divider"></div>
                                        <a class="dropdown-item text-danger" href="javascript:void(0);"
                                           data-cancel-bill="{{ $billing->id }}"
                                           data-cancel-url="{{ route('app.insurance.cancel', $billing) }}"
                                           data-bill-label="{{ \Illuminate\Support\Str::limit($billing->service, 40) }}">
                                            <i class="ti tabler-ban me-1"></i> Cancel Bill
                                        </a>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="card-footer d-flex justify-content-between align-items-center flex-wrap gap-2">
            <small class="text-muted">
                Showing {{ $billings->firstItem() }}–{{ $billings->lastItem() }} of {{ number_format($billings->total()) }}
            </small>
            {{ $billings->links() }}
        </div>
    @endif
</div>

@push('scripts')
<script>
    window.rebindBillsTable = function () {
        const selectAll = document.getElementById('select-all-bills');
        const bulk = document.getElementById('bulk-actions');
        const countEl = document.getElementById('selected-count');
        if (!selectAll) return;

        const boxes = () => Array.from(document.querySelectorAll('.bill-checkbox'));

        function refresh() {
            const checked = boxes().filter(b => b.checked);
            if (bulk) bulk.style.display = checked.length ? '' : 'none';
            if (countEl) countEl.textContent = checked.length;
            if (selectAll) selectAll.checked = checked.length > 0 && checked.length === boxes().length;
        }

        selectAll.onchange = function () {
            boxes().forEach(b => b.checked = selectAll.checked);
            refresh();
        };
        boxes().forEach(b => b.onchange = refresh);
        refresh();

        function refreshResults() {
            const form = document.getElementById('insurance-filter-form');
            const select = form && form.querySelector('select');
            if (select) {
                select.dispatchEvent(new Event('change'));
            } else {
                window.location.reload();
            }
        }

        async function bulkAction(action, reason) {
            const ids = boxes().filter(b => b.checked).map(b => b.value);
            if (!ids.length) return;

            try {
                const res = await fetch('{{ route('app.insurance.bulk') }}', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ action: action, billing_ids: ids, reason: reason })
                });
                const data = await res.json();
                window.globalModalNotify(data.notify);
                if (res.ok) refreshResults();
            } catch (e) {
                window.globalModalNotify({ type: 'error', message: 'Could not update the selected bills.' });
            }
        }

        const approveBtn = document.getElementById('bulk-approve');
        if (approveBtn) approveBtn.onclick = () => bulkAction('approve');

        const cancelBtn = document.getElementById('bulk-cancel');
        if (cancelBtn) cancelBtn.onclick = () => {
            Swal.fire({
                icon: 'warning', title: 'Cancel selected bills?',
                input: 'text', inputPlaceholder: 'Reason (optional)',
                showCancelButton: true, confirmButtonText: 'Cancel bills',
                customClass: { confirmButton: 'btn btn-danger me-2', cancelButton: 'btn btn-label-secondary' },
                buttonsStyling: false
            }).then(r => { if (r.isConfirmed) bulkAction('cancel', r.value || null); });
        };

        document.querySelectorAll('[data-cancel-bill]').forEach(function (link) {
            link.onclick = function () {
                const url = this.dataset.cancelUrl;
                Swal.fire({
                    icon: 'warning',
                    title: 'Cancel this bill?',
                    html: '<div class="small text-muted">' + (this.dataset.billLabel || '') + '</div>',
                    input: 'text', inputPlaceholder: 'Reason (optional)',
                    showCancelButton: true, confirmButtonText: 'Cancel bill',
                    customClass: { confirmButton: 'btn btn-danger me-2', cancelButton: 'btn btn-label-secondary' },
                    buttonsStyling: false
                }).then(r => {
                    if (!r.isConfirmed) return;
                    fetch(url, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ reason: r.value || null })
                    }).then(res => res.json()).then(data => {
                        window.globalModalNotify(data.notify);
                        refreshResults();
                    });
                });
            };
        });
    };
    window.rebindBillsTable();
</script>
@endpush
