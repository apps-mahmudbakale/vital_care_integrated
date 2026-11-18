@extends('layouts.app')

@push('scripts')
<script>
    $(document).ready(function() {
        const selectAll = $('#select-all-billing');
        const checkboxes = $('.billing-checkbox');
        const bulkActions = $('#bulk-actions');
        const selectedCount = $('#selected-count');
        const selectedTotal = $('#selected-total'); // New element
        const payBtn = $('#pay-selected-btn');

        function updateBulkActions() {
            const checkedCount = $('.billing-checkbox:checked').length;
            if (checkedCount > 0) {
                bulkActions.show();
                selectedCount.text(checkedCount);
                
                const selectedIds = [];
                let totalAmount = 0;
                let commonRef = null;
                let multiRef = false;

                $('.billing-checkbox:checked').each(function() {
                    selectedIds.push($(this).val());
                    totalAmount += parseFloat($(this).data('amount') || 0); // Sum amount
                    
                    const ref = $(this).data('ref');
                    if (commonRef === null) commonRef = ref;
                    else if (commonRef !== ref) multiRef = true;
                });

                // Update total display
                selectedTotal.text(totalAmount.toLocaleString('en-NG', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));

                // Set URL - if multiple refs, use a dummy ref or the first one, 
                // but pass all items. The controller should handle it.
                const baseUrl = "{{ route('app.billing.payment_form', ':ref') }}";
                const url = baseUrl.replace(':ref', multiRef ? 'bulk' : commonRef) + '?items=' + selectedIds.join(',');
                payBtn.attr('data-url', url);
            } else {
                bulkActions.hide();
            }
        }

        selectAll.on('change', function() {
            checkboxes.prop('checked', this.checked);
            updateBulkActions();
        });

        checkboxes.on('change', function() {
            updateBulkActions();
            if (!this.checked) selectAll.prop('checked', false);
            if ($('.billing-checkbox:checked').length === checkboxes.length) selectAll.prop('checked', true);
        });
    });
</script>
@endpush

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Billing & Transactions</h5>
            <div class="d-flex gap-2">
            <a href="{{ route('app.insurance.bills') }}" class="btn btn-label-info">
                <i class="ti tabler-file-invoice me-1"></i> Insurance Bills
            </a>
            <a href="{{ route('app.billing.sponsors') }}" class="btn btn-label-primary">
                <i class="ti tabler-building-bank me-1"></i> Sponsor Statements
            </a>
            <div id="bulk-actions" style="display: none;">
                <button type="button" class="btn btn-primary" id="pay-selected-btn" data-bs-toggle="modal" data-bs-target="#global-modal">
                    <i class="ti tabler-credit-card me-1"></i> Pay Selected (<span id="selected-count">0</span>) - ₦<span id="selected-total">0.00</span>
                </button>
            </div>
            </div>
        </div>
        <div class="table-responsive text-nowrap">
            <table class="table table-hover" id="billing-table">
                <thead>
                    <tr>
                        <th width="30">
                            <input class="form-check-input" type="checkbox" id="select-all-billing">
                        </th>
                        <th>Date</th>
                        <th>Service</th>
                        <th>Ref</th>
                        <th>Payer / Patient</th>
                        <th class="text-end">Payable</th>
                        <th class="text-end">Covered</th>
                        <th>Plan</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody class="table-border-bottom-0">
                    @forelse($billings as $billing)
                    <tr>
                        <td>
                            @if(!in_array($billing->status, ['paid', 'void']))
                            <input class="form-check-input billing-checkbox" type="checkbox" value="{{ $billing->id }}" data-ref="{{ $billing->bill_ref }}" data-amount="{{ $billing->outstanding() }}">
                            @endif
                        </td>
                        <td>{{ $billing->created_at->format('d M Y') }}</td>
                        <td>{{ Str::limit($billing->service, 30) }}</td>
                        <td><small class="text-muted">{{ $billing->bill_ref }}</small></td>
                        <td>
                            @if($billing->patient)
                                <div class="d-flex flex-column">
                                    <span class="fw-semibold">{{ $billing->patient->user->firstname ?? '' }} {{ $billing->patient->user->lastname ?? '' }}</span>
                                    <small class="text-muted">{{ $billing->patient->hospital_no }}</small>
                                </div>
                            @else
                                <span class="text-muted">Unknown</span>
                            @endif
                        </td>
                        <td class="text-end">₦ {{ number_format($billing->payable_amount ?? $billing->amount, 2) }}</td>
                        <td class="text-end text-success">₦ {{ number_format($billing->covered_amount ?? 0, 2) }}</td>
                        <td>
                            @if($billing->plan)
                                <span class="badge bg-label-info">{{ $billing->plan->name }}</span>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td>
                            @php
                                $statusBadge = match ($billing->status) {
                                    'paid'           => ['success', 'Paid'],
                                    'partially_paid' => ['info', 'Part Paid'],
                                    'void'           => ['secondary', 'Void'],
                                    default          => ['warning', 'Unpaid'],
                                };
                            @endphp
                            <span class="badge bg-label-{{ $statusBadge[0] }}">{{ $statusBadge[1] }}</span>
                        </td>
                        <td>
                            <div class="dropdown">
                                <button type="button" class="btn p-0 dropdown-toggle hide-arrow" data-bs-toggle="dropdown">
                                    <i class="ti tabler-dots-vertical"></i>
                                </button>
                                <div class="dropdown-menu">
                                    @if($billing->bill_ref)
                                    <a class="dropdown-item" href="javascript:void(0);" 
                                       data-url="{{ route('app.billing.show', $billing->bill_ref) }}"
                                       data-bs-toggle="modal"
                                       data-bs-target="#global-modal">
                                        <i class="ti tabler-eye me-1"></i> View Details
                                    </a>
                                    @endif
                                    <!-- Add Payment Action -->
                                    @if(!in_array($billing->status, ['paid', 'void']))
                                    <a class="dropdown-item" href="javascript:void(0);"
                                       data-url="{{ route('app.billing.payment_form', $billing->bill_ref) }}?items={{ $billing->id }}"
                                       data-bs-toggle="modal"
                                       data-bs-target="#global-modal">
                                        <i class="ti tabler-credit-card me-1"></i> Make Payment
                                    </a>
                                    @else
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
                            <div class="text-muted mb-2">No billing records found.</div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">
            {{ $billings->links() }}
        </div>
    </div>
</div>
@endsection

