@extends('layouts.app')

@section('title', 'Antenatal Reconciliation')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="py-3 mb-0">
            <span class="text-muted fw-light">Antenatal / Reports /</span> Bill &amp; Order Reconciliation
        </h4>
        <a href="{{ route('app.antenatal-enrollments.show', $enrollment) }}" class="btn btn-label-secondary">
            <i class="ti tabler-arrow-left me-1"></i> Back to enrollment
        </a>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3"><span class="text-muted d-block">Enrollment</span><strong>{{ $enrollment->enrollment_no }}</strong></div>
                <div class="col-md-3"><span class="text-muted d-block">Patient</span><strong>{{ $enrollment->patient?->user?->FullName() ?? 'Unknown patient' }}</strong></div>
                <div class="col-md-3"><span class="text-muted d-block">Package</span><strong>{{ $enrollment->package?->name ?? '—' }}</strong></div>
                <div class="col-md-3"><span class="text-muted d-block">Bill Ref</span><strong>{{ $reconciliation['bill_ref'] ?? '—' }}</strong></div>
            </div>
            <div class="mt-3">
                <span class="text-muted d-block">Package payment state</span>
                <span class="badge {{ $reconciliation['package_paid'] ? 'bg-label-success' : 'bg-label-danger' }}">
                    {{ $reconciliation['package_paid'] ? 'Paid' : 'Unpaid' }}
                </span>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><h5 class="card-title mb-0">Package Charges</h5></div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm table-striped mb-0">
                            <thead><tr><th>Service</th><th>Gross</th><th>Payable</th><th>Settled</th></tr></thead>
                            <tbody>
                                @forelse($reconciliation['package_charges'] as $charge)
                                    <tr>
                                        <td>{{ $charge['service'] }}</td>
                                        <td>{{ number_format($charge['gross'], 2) }}</td>
                                        <td>{{ number_format($charge['payable'], 2) }}</td>
                                        <td><span class="badge {{ $charge['settled'] ? 'bg-label-success' : 'bg-label-danger' }}">{{ $charge['settled'] ? 'Yes' : 'No' }}</span></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center text-muted">No package charge found for this bill reference.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <p class="text-muted small mt-3 mb-0">Other charges on this bill (investigations, drugs): <strong>{{ number_format($reconciliation['other_charge_total'], 2) }}</strong></p>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><h5 class="card-title mb-0">Downstream Orders</h5></div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm table-striped mb-0">
                            <thead><tr><th>Type</th><th>Service</th><th>Request / Bill Ref</th><th>Status</th></tr></thead>
                            <tbody>
                                @forelse($reconciliation['orders'] as $order)
                                    <tr>
                                        <td>{{ $order['type'] }}</td>
                                        <td>{{ $order['service'] }}</td>
                                        <td><small>{{ $order['request_ref'] ?? '—' }}</small></td>
                                        <td>{{ $order['status'] ?? '—' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center text-muted">No lab, scan or pharmacy orders linked to this episode.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
