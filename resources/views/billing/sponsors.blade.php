@extends('layouts.app')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Sponsor / HMO Statements</h5>
            <a href="{{ route('app.billing.index') }}" class="btn btn-label-secondary">
                <i class="ti tabler-arrow-left me-1"></i> Back to Billing
            </a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Plan</th>
                        <th class="text-end">Total Covered</th>
                        <th class="text-end">Unbilled Lines</th>
                        <th>Generate Invoice</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($plans as $plan)
                    <tr>
                        <td>
                            <span class="fw-semibold">{{ $plan->name }}</span>
                            @if($plan->code)
                                <small class="text-muted d-block">{{ $plan->code }}</small>
                            @endif
                        </td>
                        <td class="text-end">₦ {{ number_format($plan->covered_total, 2) }}</td>
                        <td class="text-end">
                            <span class="badge bg-label-{{ $plan->open_lines ? 'warning' : 'secondary' }}">{{ $plan->open_lines }}</span>
                        </td>
                        <td>
                            <form method="POST" action="{{ route('app.billing.sponsors.invoice') }}" class="d-flex gap-2 align-items-end flex-wrap">
                                @csrf
                                <input type="hidden" name="plan_id" value="{{ $plan->id }}">
                                <div>
                                    <label class="form-label mb-0 small">From</label>
                                    <input type="date" name="period_start" class="form-control form-control-sm">
                                </div>
                                <div>
                                    <label class="form-label mb-0 small">To</label>
                                    <input type="date" name="period_end" class="form-control form-control-sm">
                                </div>
                                <button type="submit" class="btn btn-sm btn-primary" @disabled(!$plan->open_lines)>
                                    <i class="ti tabler-file-invoice me-1"></i> Invoice
                                </button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="text-center text-muted py-4">No insurance plans configured.</td>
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
