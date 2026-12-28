@extends('layouts.app')

@section('title', 'Optical Exam — Payment Required')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card">
                <div class="card-body text-center py-5">
                    <div class="avatar avatar-xl mx-auto mb-4">
                        <span class="avatar-initial rounded-circle bg-label-warning">
                            <i class="ti tabler-cash fs-1"></i>
                        </span>
                    </div>
                    <h4 class="mb-1">Payment Required</h4>
                    <p class="text-muted mb-4">
                        The optical examination for
                        <strong>{{ $patient->user->FullName() }}</strong>
                        ({{ $patient->hospital_no }}) must be paid before the exam can be recorded.
                    </p>

                    <div class="d-flex justify-content-center gap-4 mb-4">
                        <div>
                            <small class="text-muted d-block">Exam Fee</small>
                            <h5 class="mb-0 text-primary">₦{{ number_format((float) $billing->payable_amount, 2) }}</h5>
                        </div>
                        <div>
                            <small class="text-muted d-block">Reference</small>
                            <h6 class="mb-0"><code>{{ $billing->bill_ref }}</code></h6>
                        </div>
                        <div>
                            <small class="text-muted d-block">Status</small>
                            <h6 class="mb-0 text-capitalize">{{ str_replace('_', ' ', $billing->status) }}</h6>
                        </div>
                    </div>

                    <div class="d-flex justify-content-center gap-2">
                        <a href="javascript:void(0)"
                           class="btn btn-primary"
                           data-bs-toggle="modal"
                           data-bs-target="#global-modal"
                           data-url="{{ route('app.billing.payment_form', $billing->bill_ref) }}">
                            <i class="ti tabler-credit-card me-1"></i> Take Payment
                        </a>
                        <a href="{{ isset($optometryRequest) && $optometryRequest ? route('app.ophthalmology.optometry-request.exam', $optometryRequest) : route('app.ophthalmology.optometry-exam', $patient) }}" class="btn btn-label-secondary">
                            <i class="ti tabler-refresh me-1"></i> Check Payment
                        </a>
                    </div>
                    <p class="text-muted small mt-3 mb-0">
                        Complete the payment at the cashier, then click <strong>Check Payment</strong> to open the exam form.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
