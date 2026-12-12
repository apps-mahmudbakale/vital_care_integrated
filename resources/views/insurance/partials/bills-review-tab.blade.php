<div class="card shadow-sm">
@php
    $isReview = true;
    $routePrefix = 'app.insurance.';
    $payUrl = function ($billing) {
        return route('app.billing.payment_form', $billing->bill_ref) . '?items=' . $billing->id;
    };
@endphp

<div id="review-bills-results">

  <div class="card-body border-bottom py-3">
      <form method="GET" action="" class="row g-2 align-items-end insurance-filter-form"
            id="" data-targets="" data-mode="">
          <input type="hidden" name="mode" value="">
          @if(!empty($filters['patient_id']))
              <input type="hidden" name="patient_id" value="{{ $filters['patient_id'] }}">
          @endif
          @if(!empty($filters['admission_id']))
              <input type="hidden" name="admission_id" value="{{ $filters['admission_id'] }}">
          @endif
          <input type="hidden" name="start" value="{{ $filters['start'] ?? '' }}" class="filter-start">
          <input type="hidden" name="stop" value="{{ $filters['stop'] ?? '' }}" class="filter-stop">

          <div class="col-xl-4 col-md-6">
              <label class="form-label small fw-semibold mb-1">Insurance Plan</label>
              <select name="plan_id" class="form-select form-select-sm">
                  <option value="">All Plans</option>
                  @foreach($plans as $plan)
                      <option value="{{ $plan->id }}" @selected((string) ($filters['plan_id'] ?? '') === (string) $plan->id)>{{ $plan->name }}</option>
                  @endforeach
              </select>
          </div>

          <div class="col-xl-4 col-md-6">
              <label class="form-label small fw-semibold mb-1">Transaction Type</label>
              <select name="type" class="form-select form-select-sm">
                  <option value="">All Types</option>
                  <option value="insurance" @selected(($filters['type'] ?? '') === 'insurance')>Insurance Credit</option>
                  <option value="self_pay" @selected(($filters['type'] ?? '') === 'self_pay')>Self Pay</option>
              </select>
          </div>

          <div class="col-xl-4 col-md-6">
              <label class="form-label small fw-semibold mb-1">Date Range</label>
              <input type="text" id="" class="form-control form-control-sm bills-date-range"
                     placeholder="Any date" autocomplete="off"
                     value="{{ !empty($filters['start']) && !empty($filters['stop']) ? \Carbon\Carbon::parse($filters['start'])->format('d M Y') . ' – ' . \Carbon\Carbon::parse($filters['stop'])->format('d M Y') : '' }}">
          </div>
      </form>
  </div>

    {{-- Bulk action bar (hidden until rows are checked) --}}
    <div class="border-bottom py-2 px-3 d-flex align-items-center gap-2 flex-wrap"
         id="review-bulk-actions" style="display: none !important;">
        <span class="small text-muted"><span id="review-selected-count">0</span> selected</span>

        @if(auth()->user()->can('read-billing'))
            <button type="button" class="btn btn-sm btn-primary" id="review-bulk-approve">
                <i class="ti tabler-circle-check me-1"></i> Approve selected
            </button>
        @endif

        @role('admin')
            <button type="button" class="btn btn-sm btn-label-danger" id="review-bulk-cancel">
                <i class="ti tabler-ban me-1"></i> Cancel selected
            </button>
        @endrole
    </div>

    @if($billings->isEmpty())
        <div class="text-center py-5">
            <div class="avatar avatar-lg mx-auto mb-3">
                <span class="avatar-initial rounded bg-label-secondary">
                    <i class="ti tabler-clipboard-check icon-lg"></i>
                </span>
            </div>
            <h6 class="mb-1">Nothing waiting for review</h6>
            <p class="text-muted small mb-0">Adjust the filters above or check back later.</p>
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
                                       id="review-select-all"
                                       title="Select / deselect all">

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
                                            <a class="dropdown-item" href="javascript:void(0);" id="review-item-select-all">
                                                <i class="ti tabler-checks me-1"></i> Select all
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item" href="javascript:void(0);" id="review-item-unselect-all">
                                                <i class="ti tabler-square me-1"></i> Unselect all
                                            </a>
                                        </li>
                                        <li><hr class="dropdown-divider"></li>
                                        @if(auth()->user()->can('read-billing'))
                                            <li>
                                                <a class="dropdown-item text-primary" href="javascript:void(0);" id="review-dd-approve">
                                                    <i class="ti tabler-circle-check me-1"></i> Approve selected
                                                </a>
                                            </li>
                                        @endif
                                        @role('admin')
                                            <li>
                                                <a class="dropdown-item text-danger" href="javascript:void(0);" id="review-dd-cancel">
                                                    <i class="ti tabler-ban me-1"></i> Cancel selected
                                                </a>
                                            </li>
                                        @endrole
                                    </ul>
                                </div>
                            </div>
                        </th>
                        <th>Date</th>
                        <th>Service</th>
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
                        @endphp
                        <tr>
                            <td>
                                <input class="form-check-input review-bill-checkbox"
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
                            <td>
                                @if($billing->plan)
                                    <span class="badge bg-label-info">{{ $billing->plan->name }}</span>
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
                                <span class="badge bg-label-warning">Awaiting Review</span>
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
                                            <i class="ti tabler-shield-check me-1"></i> Authorise / Transfer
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
                                           data-review-cancel-bill="{{ $billing->id }}"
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

</div>{{-- #review-bills-results --}}
</div>

@push('scripts')
<script>
(function () {
    'use strict';

    // ------------------------------------------------------------------ //
    // Helpers
    // ------------------------------------------------------------------ //
    function boxes() {
        return Array.from(document.querySelectorAll('.review-bill-checkbox'));
    }

    function checkedBoxes() {
        return boxes().filter(b => b.checked);
    }

    function refreshBulkBar() {
        const checked  = checkedBoxes();
        const bar      = document.getElementById('review-bulk-actions');
        const countEl  = document.getElementById('review-selected-count');
        const selectAll = document.getElementById('review-select-all');

        if (bar)      bar.style.setProperty('display', checked.length ? 'flex' : 'none', 'important');
        if (countEl)  countEl.textContent = checked.length;
        if (selectAll) {
            selectAll.indeterminate = checked.length > 0 && checked.length < boxes().length;
            selectAll.checked       = checked.length > 0 && checked.length === boxes().length;
        }
    }

    function refreshResults() {
        // Re-fire the first select change on the AJAX filter form so the table reloads.
        const form   = document.getElementById('review-filter-form');
        const select = form && form.querySelector('select');
        if (select) {
            select.dispatchEvent(new Event('change'));
        } else {
            window.location.reload();
        }
    }

    async function bulkAction(action, reason) {
        const ids = checkedBoxes().map(b => b.value);
        if (!ids.length) {
            window.globalModalNotify && window.globalModalNotify({ type: 'info', message: 'No bills selected.' });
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
                body: JSON.stringify({ action, billing_ids: ids, reason: reason || null }),
            });
            const data = await res.json();
            if (window.globalModalNotify) window.globalModalNotify(data.notify);
            if (res.ok) refreshResults();
        } catch (e) {
            if (window.globalModalNotify) {
                window.globalModalNotify({ type: 'error', message: 'Could not update the selected bills.' });
            }
        }
    }

    // ------------------------------------------------------------------ //
    // Wire up master checkbox (column header)
    // ------------------------------------------------------------------ //
    const selectAll = document.getElementById('review-select-all');
    if (selectAll) {
        selectAll.addEventListener('change', function () {
            boxes().forEach(b => { b.checked = this.checked; });
            refreshBulkBar();
        });
    }

    // Individual row checkboxes
    boxes().forEach(b => b.addEventListener('change', refreshBulkBar));

    // ------------------------------------------------------------------ //
    // Dropdown: Select all / Unselect all
    // ------------------------------------------------------------------ //
    const ddSelectAll = document.getElementById('review-item-select-all');
    if (ddSelectAll) {
        ddSelectAll.addEventListener('click', function () {
            boxes().forEach(b => { b.checked = true; });
            refreshBulkBar();
        });
    }

    const ddUnselectAll = document.getElementById('review-item-unselect-all');
    if (ddUnselectAll) {
        ddUnselectAll.addEventListener('click', function () {
            boxes().forEach(b => { b.checked = false; });
            refreshBulkBar();
        });
    }

    // ------------------------------------------------------------------ //
    // Dropdown: Approve / Cancel  (mirror the bulk action bar buttons)
    // ------------------------------------------------------------------ //
    const ddApprove = document.getElementById('review-dd-approve');
    if (ddApprove) ddApprove.addEventListener('click', () => bulkAction('approve'));

    const ddCancel = document.getElementById('review-dd-cancel');
    if (ddCancel) {
        ddCancel.addEventListener('click', function () {
            if (typeof Swal === 'undefined') { bulkAction('cancel'); return; }
            Swal.fire({
                icon: 'warning',
                title: 'Cancel selected bills?',
                input: 'text',
                inputPlaceholder: 'Reason (optional)',
                showCancelButton: true,
                confirmButtonText: 'Cancel bills',
                customClass: { confirmButton: 'btn btn-danger me-2', cancelButton: 'btn btn-label-secondary' },
                buttonsStyling: false,
            }).then(r => { if (r.isConfirmed) bulkAction('cancel', r.value); });
        });
    }

    // ------------------------------------------------------------------ //
    // Bulk action bar buttons
    // ------------------------------------------------------------------ //
    const approveBtn = document.getElementById('review-bulk-approve');
    if (approveBtn) approveBtn.addEventListener('click', () => bulkAction('approve'));

    const cancelBtn = document.getElementById('review-bulk-cancel');
    if (cancelBtn) {
        cancelBtn.addEventListener('click', function () {
            if (typeof Swal === 'undefined') { bulkAction('cancel'); return; }
            Swal.fire({
                icon: 'warning',
                title: 'Cancel selected bills?',
                input: 'text',
                inputPlaceholder: 'Reason (optional)',
                showCancelButton: true,
                confirmButtonText: 'Cancel bills',
                customClass: { confirmButton: 'btn btn-danger me-2', cancelButton: 'btn btn-label-secondary' },
                buttonsStyling: false,
            }).then(r => { if (r.isConfirmed) bulkAction('cancel', r.value); });
        });
    }

    // ------------------------------------------------------------------ //
    // Per-row Cancel Bill
    // ------------------------------------------------------------------ //
    document.querySelectorAll('[data-review-cancel-bill]').forEach(function (link) {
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
    // Expose a re-bind hook so the AJAX filter swap can reinitialise
    // ------------------------------------------------------------------ //
    window.rebindReviewTab = function () {
        boxes().forEach(b => b.addEventListener('change', refreshBulkBar));
        document.querySelectorAll('[data-review-cancel-bill]').forEach(function (link) {
            link.addEventListener('click', link._reviewCancelHandler || function () {});
        });
        refreshBulkBar();
    };

})();
</script>
@endpush
