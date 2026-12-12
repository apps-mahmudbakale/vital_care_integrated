
@extends('layouts.app')

@section('content')

<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">Insurance Services Report</h4>
            <p class="text-muted mb-0">
                View all services rendered to patients under insurance.
            </p>
        </div>

        <button type="button"
                class="btn btn-outline-primary"
                onclick="window.print()">
            <i class="fas fa-print me-1"></i>
            Print Report
        </button>
    </div>

    {{-- Summary --}}
    <div class="row g-3 mb-4">

        <div class="col-md-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted small">Total Services</div>
                    <h4 class="mb-0">
                        {{ number_format($summary['total_services']) }}
                    </h4>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted small">Gross Amount</div>
                    <h4 class="mb-0">
                        ₦{{ number_format($summary['gross_amount'], 2) }}
                    </h4>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted small">Insurance Covered</div>
                    <h4 class="mb-0 text-success">
                        ₦{{ number_format($summary['covered_amount'], 2) }}
                    </h4>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted small">Patient Contribution</div>
                    <h4 class="mb-0 text-primary">
                        ₦{{ number_format($summary['patient_share'], 2) }}
                    </h4>
                </div>
            </div>
        </div>

    </div>

    {{-- Filters --}}
    <div class="card mb-4">
        <div class="card-body">

            <form method="GET"
                  action="{{ route('app.insurance.services-report') }}">

                <div class="row g-3">

                    <div class="col-md-3">
                        <label class="form-label">Insurance Plan</label>

                        <select name="plan_id" class="form-select">
                            <option value="">All Insurance Plans</option>

                            @foreach($plans as $plan)
                                <option value="{{ $plan->id }}"
                                    @selected(($filters['plan_id'] ?? '') == $plan->id)>
                                    {{ $plan->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Service Category</label>

                        <select name="category" class="form-select">
                            <option value="">All Categories</option>

                            @foreach($categories as $category)
                                <option value="{{ $category['value'] }}"
                                    @selected(($filters['category'] ?? '') == $category['value'])>
                                    {{ $category['label'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">From Date</label>

                        <input type="date"
                               name="start"
                               class="form-control"
                               value="{{ $filters['start'] ?? '' }}">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">To Date</label>

                        <input type="date"
                               name="stop"
                               class="form-control"
                               value="{{ $filters['stop'] ?? '' }}">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Approval Status</label>

                        <select name="approval" class="form-select">
                            <option value="">All Approval Statuses</option>

                            <option value="1"
                                @selected(($filters['approval'] ?? '') === '1')>
                                Approved
                            </option>

                            <option value="0"
                                @selected(($filters['approval'] ?? '') === '0')>
                                Awaiting Review
                            </option>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Billing Status</label>

                        <select name="status" class="form-select">
                            <option value="all">All Statuses</option>
                            <option value="paid"
                                @selected(($filters['status'] ?? '') === 'paid')>
                                Paid
                            </option>
                            <option value="partially_paid"
                                @selected(($filters['status'] ?? '') === 'partially_paid')>
                                Partially Paid
                            </option>
                            <option value="unpaid"
                                @selected(($filters['status'] ?? '') === 'unpaid')>
                                Unpaid
                            </option>
                            <option value="void"
                                @selected(($filters['status'] ?? '') === 'void')>
                                Void
                            </option>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Search</label>

                        <input type="text"
                               name="search"
                               class="form-control"
                               placeholder="Patient, hospital number, service..."
                               value="{{ $filters['search'] ?? '' }}">
                    </div>

                    <div class="col-md-2 d-flex align-items-end">
                        <button class="btn btn-primary w-100">
                            <i class="fas fa-filter me-1"></i>
                            Filter
                        </button>
                    </div>

                    <div class="col-md-2 d-flex align-items-end">
                        <a href="{{ route('app.insurance.services-report') }}"
                           class="btn btn-light border w-100">
                            Reset
                        </a>
                    </div>

                </div>
            </form>

        </div>
    </div>

    {{-- Services Table --}}
    <div class="card">
        <div class="card-header d-flex justify-content-between">
            <strong>Patient Insurance Services</strong>

            <span class="text-muted small">
                {{ $billings->total() }} records
            </span>
        </div>

        <div class="table-responsive">

            <table class="table table-hover align-middle mb-0">

                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Patient</th>
                        <th>Hospital No.</th>
                        <th>Service Date</th>
                        <th>Insurance Plan</th>
                        <th>Category</th>
                        <th>Service Description</th>
                        <th class="text-end">Quantity</th>
                        <th class="text-end">Gross Amount</th>
                        <th class="text-end">Insurance Covered</th>
                        <th class="text-end">Patient Share</th>
                        <th>Approval</th>
                        <th>Billing Status</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($billings as $index => $bill)

                        @php
                            $patientUser = $bill->patient?->user;

                            $patientName = trim(
                                ($patientUser?->firstname ?? '') . ' ' .
                                ($patientUser?->lastname ?? '')
                            );

                            $serviceParts = explode(
                                ':',
                                (string) $bill->service,
                                2
                            );

                            $category = ucfirst(trim($serviceParts[0] ?? 'Other'));

                            $description = trim(
                                $serviceParts[1] ?? $bill->service ?? 'N/A'
                            );
                        @endphp

                        <tr>
                            <td>
                                {{ $billings->firstItem() + $index }}
                            </td>

                            <td>
                                <strong>
                                    {{ $patientName ?: 'Unknown Patient' }}
                                </strong>
                            </td>

                            <td>
                                {{ $bill->patient?->hospital_no ?? 'N/A' }}
                            </td>

                            <td>
                                {{ $bill->created_at?->format('d M Y') ?? 'N/A' }}
                            </td>

                            <td>
                                {{ $bill->plan?->name ?? 'N/A' }}
                            </td>

                            <td>
                                <span class="badge bg-light text-dark">
                                    {{ $category }}
                                </span>
                            </td>

                            <td>
                                {{ $description }}
                            </td>

                            <td class="text-end">
                                {{ number_format((float) $bill->quantity, 2) }}
                            </td>

                            <td class="text-end">
                                ₦{{ number_format(
                                    (float) ($bill->gross_amount ?? $bill->amount),
                                    2
                                ) }}
                            </td>

                            <td class="text-end text-success">
                                ₦{{ number_format(
                                    (float) $bill->covered_amount,
                                    2
                                ) }}
                            </td>

                            <td class="text-end">
                                ₦{{ number_format(
                                    (float) ($bill->payable_amount ?? $bill->amount),
                                    2
                                ) }}
                            </td>

                            <td>
                                @if($bill->is_approved)
                                    <span class="badge bg-success">
                                        Approved
                                    </span>
                                @else
                                    <span class="badge bg-warning text-dark">
                                        Awaiting Review
                                    </span>
                                @endif
                            </td>

                            <td>
                                @php
                                    $statusClass = match($bill->status) {
                                        'paid' => 'success',
                                        'partially_paid' => 'info',
                                        'void' => 'danger',
                                        default => 'warning',
                                    };
                                @endphp

                                <span class="badge bg-{{ $statusClass }}">
                                    {{ ucfirst(str_replace('_', ' ', $bill->status ?? 'unpaid')) }}
                                </span>
                            </td>
                        </tr>

                    @empty

                        <tr>
                            <td colspan="13" class="text-center py-5">
                                <div class="text-muted">
                                    <i class="fas fa-folder-open fa-2x mb-2"></i>
                                    <p class="mb-0">
                                        No insurance services found.
                                    </p>
                                </div>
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
