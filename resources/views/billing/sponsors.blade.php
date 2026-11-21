@extends('layouts.app')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <div>
                <h5 class="mb-0">Sponsor / HMO Statements</h5>
                <small class="text-muted">Draft invoices from unbilled charges, then record what each sponsor pays.</small>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('app.insurance.debtors') }}" class="btn btn-label-info">
                    <i class="ti tabler-building-bank me-1"></i> Insurance Debtors
                </a>
                <a href="{{ route('app.billing.index') }}" class="btn btn-label-secondary">
                    <i class="ti tabler-arrow-left me-1"></i> Back to Billing
                </a>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Plan</th>
                        <th class="text-end">Covered</th>
                        <th class="text-end">Received</th>
                        <th class="text-end">Balance</th>
                        <th class="text-end">Unbilled</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($plans as $plan)
                    @php
                        $row = collect($summary)->firstWhere('plan_id', $plan->id) ?? ['covered' => 0, 'paid' => 0, 'balance' => 0];
                    @endphp
                    <tr id="plan-{{ $plan->id }}">
                        <td>
                            <span class="fw-semibold">{{ $plan->name }}</span>
                            @if($plan->code)
                                <small class="text-muted d-block">{{ $plan->code }}</small>
                            @endif
                        </td>
                        <td class="text-end">₦ {{ number_format($row['covered'], 2) }}</td>
                        <td class="text-end text-success">₦ {{ number_format($row['paid'], 2) }}</td>
                        <td class="text-end fw-semibold">₦ {{ number_format($row['balance'], 2) }}</td>
                        <td class="text-end">
                            <span class="badge bg-label-{{ $plan->open_lines ? 'warning' : 'secondary' }}">{{ $plan->open_lines }}</span>
                        </td>
                        <td>
                            <div class="d-flex gap-2 flex-wrap">
                                <a href="javascript:void(0);" class="btn btn-sm btn-label-primary"
                                   data-bs-toggle="modal" data-bs-target="#global-modal" data-size="xl"
                                   data-url="{{ route('app.billing.sponsors.invoices', $plan) }}">
                                    <i class="ti tabler-files me-1"></i> Invoices ({{ $plan->invoices_count }})
                                </a>
                                <a href="javascript:void(0);" class="btn btn-sm btn-outline-primary"
                                   data-bs-toggle="modal" data-bs-target="#global-modal" data-size="lg"
                                   data-url="{{ route('app.billing.sponsors.payment', $plan) }}">
                                    <i class="ti tabler-cash me-1"></i> Fee For Service
                                </a>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">No insurance plans configured.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Recent Insurance Charges</h5>
        </div>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Patient</th>
                        <th>Service</th>
                        <th>Ref</th>
                        <th>Plan</th>
                        <th class="text-end">Gross</th>
                        <th class="text-end">Covered</th>
                        <th class="text-end">Patient Pays</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recent as $billing)
                    <tr>
                        <td>{{ $billing->created_at->format('d M Y') }}</td>
                        <td>
                            @if($billing->patient)
                                {{ $billing->patient->user->firstname ?? '' }} {{ $billing->patient->user->lastname ?? '' }}
                                <small class="text-muted d-block">{{ $billing->patient->hospital_no }}</small>
                            @else
                                <span class="text-muted">Unknown</span>
                            @endif
                        </td>
                        <td>{{ Str::limit($billing->service, 40) }}</td>
                        <td><small class="text-muted">{{ $billing->bill_ref }}</small></td>
                        <td><span class="badge bg-label-info">{{ $billing->plan->name ?? '—' }}</span></td>
                        <td class="text-end">₦ {{ number_format($billing->gross_amount, 2) }}</td>
                        <td class="text-end text-success">₦ {{ number_format($billing->covered_amount, 2) }}</td>
                        <td class="text-end">₦ {{ number_format($billing->payable_amount, 2) }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">No insurance charges yet.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
