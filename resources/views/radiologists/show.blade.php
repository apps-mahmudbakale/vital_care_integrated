@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="mb-4">
        <a href="{{ route('app.radiologists.index') }}" class="btn btn-sm btn-secondary">
            <i class="ti tabler-arrow-left"></i> Back to Radiologists
        </a>
    </div>

    <div class="row">
        <div class="col-md-4">
            <div class="card mb-4">
                <div class="card-body text-center">
                    <div class="avatar avatar-xl mx-auto mb-3">
                        <span class="avatar-initial rounded-circle bg-label-primary fs-2">
                            {{ substr($radiologist->user->firstname, 0, 1) }}{{ substr($radiologist->user->lastname, 0, 1) }}
                        </span>
                    </div>
                    <h4 class="mb-1">{{ $radiologist->user->firstname }} {{ $radiologist->user->lastname }}</h4>
                    <p class="text-muted mb-3">{{ $radiologist->user->email }}</p>
                    
                    @if($radiologist->is_active)
                        <span class="badge bg-success mb-3">Active</span>
                    @else
                        <span class="badge bg-secondary mb-3">Inactive</span>
                    @endif

                    <div class="d-grid gap-2">
                        <a href="{{ route('app.radiologists.edit', $radiologist) }}" class="btn btn-primary">
                            <i class="ti tabler-edit"></i> Edit Profile
                        </a>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <h5 class="card-title mb-3">Details</h5>
                    <div class="mb-3">
                        <small class="text-muted d-block">License Number</small>
                        <strong>{{ $radiologist->license_number ?? 'N/A' }}</strong>
                    </div>
                    <div class="mb-3">
                        <small class="text-muted d-block">Specialization</small>
                        <strong>{{ $radiologist->specialization ?? 'N/A' }}</strong>
                    </div>
                    <div class="mb-3">
                        <small class="text-muted d-block">Default Rate per Report</small>
                        <strong>{{ $radiologist->rate_per_report !== null ? '₦'.number_format($radiologist->rate_per_report, 2) : 'Not set' }}</strong>
                    </div>
                    <div>
                        <small class="text-muted d-block">Member Since</small>
                        <strong>{{ $radiologist->created_at->format('M d, Y') }}</strong>
                    </div>
                </div>
            </div>

            @if($radiologist->categoryRates->count() > 0)
            <div class="card mt-3">
                <div class="card-body">
                    <h5 class="card-title mb-3">Category-Specific Rates</h5>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Imaging Category</th>
                                    <th>Rate per Report</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($radiologist->categoryRates as $rate)
                                    <tr>
                                        <td>{{ $rate->category->name }}</td>
                                        <td><strong>₦{{ number_format($rate->rate_per_report, 2) }}</strong></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            @endif
        </div>

        <div class="col-md-8">
            <div class="row mb-4">
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="avatar flex-shrink-0 me-3">
                                    <span class="avatar-initial rounded bg-label-success">
                                        <i class="ti tabler-file-text fs-4"></i>
                                    </span>
                                </div>
                                <div>
                                    <small class="text-muted d-block">Total Reports</small>
                                    <h4 class="mb-0">{{ $radiologist->total_reports }}</h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="avatar flex-shrink-0 me-3">
                                    <span class="avatar-initial rounded bg-label-warning">
                                        <i class="ti tabler-clock fs-4"></i>
                                    </span>
                                </div>
                                <div>
                                    <small class="text-muted d-block">Pending Earnings</small>
                                    <h4 class="mb-0">₦{{ number_format($radiologist->pending_earnings, 2) }}</h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="avatar flex-shrink-0 me-3">
                                    <span class="avatar-initial rounded bg-label-primary">
                                        <i class="ti tabler-wallet fs-4"></i>
                                    </span>
                                </div>
                                <div>
                                    <small class="text-muted d-block">Wallet Balance</small>
                                    <h4 class="mb-0">₦{{ number_format($radiologist->wallet->balance ?? 0, 2) }}</h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Earnings History</h5>
                    @if($radiologist->pending_earnings > 0)
                        <button type="button" class="btn btn-sm btn-success" onclick="payAllPending()">
                            <i class="ti tabler-cash"></i> Pay All Pending (₦{{ number_format($radiologist->pending_earnings, 2) }})
                        </button>
                    @endif
                </div>
                <div class="card-body">
                    <form id="payment-form" action="{{ route('app.radiologists.pay-earnings', $radiologist) }}" method="POST">
                        @csrf
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th width="40">
                                            <input type="checkbox" id="select-all" class="form-check-input">
                                        </th>
                                        <th>Date</th>
                                        <th>Source</th>
                                        <th>Test</th>
                                        <th>Patient / Subject</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($radiologist->earnings as $earning)
                                        @php
                                            $isRis = !is_null($earning->ris_report_id);
                                            $testName = $isRis
                                                ? ($earning->risReport->order->test->name ?? 'N/A')
                                                : ($earning->radiologyResult->request->test->name ?? 'N/A');
                                            $patientName = $isRis
                                                ? ($earning->risReport->order->subject_name ?? 'N/A')
                                                : (optional(optional(optional($earning->radiologyResult)->request)->patient)->user
                                                    ? $earning->radiologyResult->request->patient->user->firstname . ' ' . $earning->radiologyResult->request->patient->user->lastname
                                                    : 'N/A');
                                        @endphp
                                        <tr>
                                            <td>
                                                @if($earning->status === 'pending')
                                                    <input type="checkbox" name="earning_ids[]" value="{{ $earning->id }}" class="form-check-input earning-checkbox">
                                                @endif
                                            </td>
                                            <td>{{ $earning->created_at->format('M d, Y') }}</td>
                                            <td>
                                                @if($isRis)
                                                    <span class="badge bg-label-info">RIS</span>
                                                @else
                                                    <span class="badge bg-label-primary">Radiology</span>
                                                @endif
                                            </td>
                                            <td>{{ $testName }}</td>
                                            <td>{{ $patientName }}</td>
                                            <td>₦{{ number_format($earning->amount, 2) }}</td>
                                            <td>
                                                @if($earning->status === 'paid')
                                                    <span class="badge bg-success">Paid</span>
                                                    <br><small class="text-muted">{{ $earning->paid_at->format('M d, Y') }}</small>
                                                @else
                                                    <span class="badge bg-warning">Pending</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="text-center py-4">
                                                <p class="text-muted mb-0">No earnings yet.</p>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="mt-3 text-end" id="payment-actions" style="display: none;">
                            <button type="button" class="btn btn-success" onclick="confirmPayment()">
                                <i class="ti tabler-cash"></i> Pay Selected Earnings
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    // Select all checkbox
    document.getElementById('select-all')?.addEventListener('change', function() {
        const checkboxes = document.querySelectorAll('.earning-checkbox');
        checkboxes.forEach(cb => cb.checked = this.checked);
        togglePaymentActions();
    });

    // Individual checkboxes
    document.querySelectorAll('.earning-checkbox').forEach(cb => {
        cb.addEventListener('change', togglePaymentActions);
    });

    function togglePaymentActions() {
        const checkedBoxes = document.querySelectorAll('.earning-checkbox:checked');
        const paymentActions = document.getElementById('payment-actions');
        if (checkedBoxes.length > 0) {
            paymentActions.style.display = 'block';
        } else {
            paymentActions.style.display = 'none';
        }
    }

    function payAllPending() {
        const checkboxes = document.querySelectorAll('.earning-checkbox');
        checkboxes.forEach(cb => cb.checked = true);
        togglePaymentActions();
        confirmPayment();
    }

    function confirmPayment() {
        const checkedBoxes = document.querySelectorAll('.earning-checkbox:checked');
        if (checkedBoxes.length === 0) {
            Swal.fire('Error', 'Please select at least one earning to pay', 'error');
            return;
        }

        let totalAmount = 0;
        checkedBoxes.forEach(cb => {
            const row = cb.closest('tr');
            const amountText = row.querySelector('td:nth-child(5)').textContent;
            const amount = parseFloat(amountText.replace(/[₦,]/g, ''));
            totalAmount += amount;
        });

        Swal.fire({
            title: 'Confirm Payment',
            html: `You are about to pay <strong>₦${totalAmount.toLocaleString('en-NG', {minimumFractionDigits: 2})}</strong> for <strong>${checkedBoxes.length}</strong> report(s).<br><br>This will credit the radiologist's wallet. Continue?`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#28a745',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, Pay Now',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('payment-form').submit();
            }
        });
    }
</script>
@endpush
@endsection
