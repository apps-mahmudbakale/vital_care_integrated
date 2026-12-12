@php
    $isReview = false;
    $routePrefix = 'app.insurance.';
    $payUrl = function ($billing) {
        return route('app.billing.payment_form', $billing->bill_ref) . '?items=' . $billing->id;
    };
@endphp

<div id="insurance-bills-results">

    {{-- Filter bar --}}
    @include('insurance.partials.filter-bar', [
        'filterAction'  => $filterAction ?? request()->url(),
        'filterOptions' => $filterOptions ?? [],
        'filters'       => $filters ?? [],
        'mode'          => 'insurance',
        'filterTargets' => ['#insurance-bills-results'],
        'filterFormId'  => 'insurance-bills-filter-form',
    ])

    {{-- Bulk action bar (hidden until rows are checked) --}}
    @role('admin')
    <div class="border-bottom py-2 px-3 d-flex align-items-center gap-2 flex-wrap"
         id="insurance-bulk-actions" style="display: none !important;">
        <span class="small text-muted"><span id="insurance-selected-count">0</span> selected</span>
        <button type="button" class="btn btn-sm btn-label-danger" id="insurance-bulk-cancel">
            <i class="ti tabler-ban me-1"></i> Cancel selected
        </button>
    </div>
    @endrole

    @if($billings->isEmpty())
        <div class="text-center py-5">
            <div class="avatar avatar-lg mx-auto mb-3">
                <span class="avatar-initial rounded bg-label-secondary">
                    <i class="ti tabler-receipt-off icon-lg"></i>
                </span>
            </div>
            <h6 class="mb-1">No insurance bills found</h6>
            <p class="text-muted small mb-0">Adjust the filters above or create a new charge from a service desk.</p>
        </div>
    @else
        <div class="table-responsive text-nowrap">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        {{-- Checkbox column with dropdown --}}
                        <th width="60">
                            <div class="d-flex align-items-center gap-1">
                                <input class="form-check-input mt-0"
                                       type="checkbox"
                                       id="insurance-select-all"
                                       title="Select / deselect all">

                                @role('admin')
                                <div class="dropdown">
                                    <button type="button"
                                            class="btn btn-sm p-0 border-0 bg-transparent dropdown-toggle dropdown-toggle-split"
                                            data-bs-toggle="dropdown"
                                            aria-expanded="false"
                                            aria-label="Bulk action options">
                                        <i class="ti tabler-caret-down small"></i>
                                    </button>
                                    <ul class="dropdown-menu">
                                        <li>
                                            <a class="dropdown-item" href="javascript:void(0);" id="insurance-item-select-all">
                                                <i class="ti tabler-checks me-1"></i> Select all
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item" href="javascript:void(0);" id="insurance-item-unselect-all">
                                                <i class="ti tabler-square me-1"></i> Unselect all
                                            </a>
                                        </li>
                                        <li><hr class="dropdown-divider"></li>
                                        <li>
                                            <a class="dropdown-item text-danger" href="javascript:void(0);" id="insurance-dd-cancel">
                                                <i class="ti tabler-ban me-1"></i> Cancel selected
                                            </a>
                                        </li>
                                    </ul>
                                </div>
                                @endrole
                            </div>
                        </th>
                        <th>Date</th>
                        <th>Service</th>
                        <th>Ref</th>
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
                            $patient     = $billing->patient;
                            $patientName = trim(($patient?->user->firstname ?? '') . ' ' . ($patient?->user->lastname ?? ''));
                            $statusBadge = match ($billing->status) {
                                'paid'           => ['success', 'Paid'],
                                'partially_paid' => ['info',    'Part Paid'],
                                'void'           => ['secondary','Cancelled'],
                                default          => ['warning', 'Unpaid'],
                            };
                        @endphp
                        <tr>
                            <td>
                                <input class="form-check-input insurance-bill-checkbox"
                                       type="checkbox"
                                       value="{{ $billing->id }}"
                                       data-outstanding="{{ $billing->outstanding() }}">
                            </td>
                            <td>
                                <span class="fw-medium">{{ $billing->created_at->format('d M Y') }}</span>
                                <div class="small text-muted">{{ $billing->created_at->format('H:i') }}</div>
                            </td>
                            <td>
                                <span class="fw-medium">{{ \Illuminate\Support\Str::limit($billing->service, 34) }}</span>
                                @if($billing->admission_id)
                                    <div class="small text-muted">
                                        Admission #{{ $billing->admission?->admission_no ?? $billing->admission_id }}
                                    </div>
                                @endif
                            </td>
                            <td><small class="text-muted">{{ $billing->bill_ref }}</small></td>
                            <td>
                                @if($billing->plan)
                                    <span class="badge bg-label-info">{{ $billing->plan->name }}</span>
                                    @if($billing->is_transferred)
                                        <div class="small text-muted mt-1">
                                            <i class="ti tabler-arrows-exchange me-1"></i>transferred
                                        </div>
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
                                    <div class="small text-muted mt-1">
                                        written off ₦{{ number_format($billing->written_off_amount, 2) }}
                                    </div>
                                @endif
                            </td>
                            <td>
                                <div class="dropdown">
                                    <button type="button"
                                            class="btn p-0 dropdown-toggle hide-arrow"
                                            data-bs-toggle="dropdown"
                                            aria-label="Bill actions">
                                        <i class="ti tabler-dots-vertical"></i>
                                    </button>
                                    <div class="dropdown-menu dropdown-menu-end">
                                        <a class="dropdown-item" href="javascript:void(0);"
                                           data-bs-toggle="modal"
                                           data-bs-target="#global-modal"
                                           data-size="lg"
                                           data-url="{{ route($routePrefix . 'authorize', $billing) }}">
                                            <i class="ti tabler-arrows-exchange me-1"></i> Transfer Bill
                                        </a>
                                        @if($billing->bill_ref)
                                            <a class="dropdown-item" href="javascript:void(0);"
                                               data-bs-toggle="modal"
                                               data-bs-target="#global-modal"
                                               data-url="{{ route('app.billing.show', $billing->bill_ref) }}">
                                                <i class="ti tabler-eye me-1"></i> View Details
                                            </a>
                                        @endif
                                        @if(!$billing->isSettled())
                                            <a class="dropdown-item" href="javascript:void(0);"
                                               data-bs-toggle="modal"
                                               data-bs-target="#global-modal"
                                               data-url="{{ $payUrl($billing) }}">
                                                <i class="ti tabler-credit-card me-1"></i> Patient Payment
                                            </a>
                                        @endif
                                        <div class="dropdown-divider"></div>
                                        <a class="dropdown-item text-danger" href="javascript:void(0);"
                                           data-ins-cancel-bill="{{ $billing->id }}"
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
                Showing {{ $billings->firstItem() }}–{{ $billings->lastItem() }}
                of {{ number_format($billings->total()) }}
            </small>
            {{ $billings->links() }}
        </div>
    @endif

</div>{{-- #insurance-bills-results --}}

@push('scripts')
<script>
(function () {
    'use strict';

    // ------------------------------------------------------------------ //
    // Helpers
    // ------------------------------------------------------------------ //
    function boxes() {
        return Array.from(document.querySelectorAll('.insurance-bill-checkbox'));
    }

    function checkedBoxes() {
        return boxes().filter(b => b.checked);
    }

    function refreshBulkBar() {
        const checked   = checkedBoxes();
        const bar       = document.getElementById('insurance-bulk-actions');
        const countEl   = document.getElementById('insurance-selected-count');
        const selectAll = document.getElementById('insurance-select-all');

        if (bar)      bar.style.setProperty('display', checked.length ? 'flex' : 'none', 'important');
        if (countEl)  countEl.textContent = checked.length;
        if (selectAll) {
            selectAll.indeterminate = checked.length > 0 && checked.length < boxes().length;
            selectAll.checked       = checked.length > 0 && checked.length === boxes().length;
        }
    }

    function refreshResults() {
        const form   = document.getElementById('insurance-bills-filter-form');
        const select = form && form.querySelector('select');
        if (select) {
            select.dispatchEvent(new Event('change'));
        } else {
            window.location.reload();
        }
    }

    async function bulkCancel(reason) {
        const ids = checkedBoxes().map(b => b.value);
        if (!ids.length) {
            if (window.globalModalNotify) window.globalModalNotify({ type: 'info', message: 'No bills selected.' });
            return;
        }
        try {
            const res = await fetch('{{ route('app.insurance.bulk') }}', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ action: 'cancel', billing_ids: ids, reason: reason || null }),
            });
            const data = await res.json();
            if (window.globalModalNotify) window.globalModalNotify(data.notify);
            if (res.ok) refreshResults();
        } catch (e) {
            if (window.globalModalNotify) {
                window.globalModalNotify({ type: 'error', message: 'Could not cancel the selected bills.' });
            }
        }
    }

    function confirmCancel(onConfirmed) {
        if (typeof Swal === 'undefined') { onConfirmed(null); return; }
        Swal.fire({
            icon: 'warning',
            title: 'Cancel selected bills?',
            input: 'text',
            inputPlaceholder: 'Reason (optional)',
            showCancelButton: true,
            confirmButtonText: 'Cancel bills',
            customClass: { confirmButton: 'btn btn-danger me-2', cancelButton: 'btn btn-label-secondary' },
            buttonsStyling: false,
        }).then(r => { if (r.isConfirmed) onConfirmed(r.value); });
    }

    // ------------------------------------------------------------------ //
    // Master checkbox
    // ------------------------------------------------------------------ //
    const selectAll = document.getElementById('insurance-select-all');
    if (selectAll) {
        selectAll.addEventListener('change', function () {
            boxes().forEach(b => { b.checked = this.checked; });
            refreshBulkBar();
        });
    }

    boxes().forEach(b => b.addEventListener('change', refreshBulkBar));

    // ------------------------------------------------------------------ //
    // Dropdown: Select all / Unselect all / Cancel selected
    // ------------------------------------------------------------------ //
    const ddSelectAll = document.getElementById('insurance-item-select-all');
    if (ddSelectAll) {
        ddSelectAll.addEventListener('click', function () {
            boxes().forEach(b => { b.checked = true; });
            refreshBulkBar();
        });
    }

    const ddUnselectAll = document.getElementById('insurance-item-unselect-all');
    if (ddUnselectAll) {
        ddUnselectAll.addEventListener('click', function () {
            boxes().forEach(b => { b.checked = false; });
            refreshBulkBar();
        });
    }

    const ddCancel = document.getElementById('insurance-dd-cancel');
    if (ddCancel) ddCancel.addEventListener('click', () => confirmCancel(bulkCancel));

    // ------------------------------------------------------------------ //
    // Bulk action bar
    // ------------------------------------------------------------------ //
    const cancelBtn = document.getElementById('insurance-bulk-cancel');
    if (cancelBtn) cancelBtn.addEventListener('click', () => confirmCancel(bulkCancel));

    // ------------------------------------------------------------------ //
    // Per-row Cancel Bill
    // ------------------------------------------------------------------ //
    document.querySelectorAll('[data-ins-cancel-bill]').forEach(function (link) {
        link.addEventListener('click', function () {
            const url   = this.dataset.cancelUrl;
            const label = this.dataset.billLabel || '';

            if (typeof Swal === 'undefined') {
                if (!confirm('Cancel this bill?')) return;
                fetch(url, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({ reason: null }),
                }).then(res => res.json()).then(data => {
                    if (window.globalModalNotify) window.globalModalNotify(data.notify);
                    refreshResults();
                });
                return;
            }

            Swal.fire({
                icon: 'warning',
                title: 'Cancel this bill?',
                html: '<div class="small text-muted">' + label + '</div>',
                input: 'text',
                inputPlaceholder: 'Reason (optional)',
                showCancelButton: true,
                confirmButtonText: 'Cancel bill',
                customClass: { confirmButton: 'btn btn-danger me-2', cancelButton: 'btn btn-label-secondary' },
                buttonsStyling: false,
            }).then(r => {
                if (!r.isConfirmed) return;
                fetch(url, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({ reason: r.value || null }),
                }).then(res => res.json()).then(data => {
                    if (window.globalModalNotify) window.globalModalNotify(data.notify);
                    refreshResults();
                });
            });
        });
    });

    // ------------------------------------------------------------------ //
    // Re-bind hook called by the AJAX filter swap after innerHTML replacement
    // ------------------------------------------------------------------ //
    window.rebindInsuranceBillsTab = function () {
        boxes().forEach(b => b.addEventListener('change', refreshBulkBar));
        refreshBulkBar();
    };

})();
</script>
@endpush
