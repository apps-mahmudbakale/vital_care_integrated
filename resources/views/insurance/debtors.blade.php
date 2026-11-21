@extends('layouts.app')

@section('title', 'Insurance Debtors')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-start flex-wrap gap-3">
            <div>
                <h5 class="mb-1">Insurance Debtors</h5>
                <p class="text-muted mb-0 small">What each sponsor still owes after receipt of fee-for-service payments.</p>
            </div>
        </div>
        @include('insurance.partials.tabs', ['current' => 'debtors'])
    </div>

    <div data-debtors-summary>
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="text-muted small mb-1">Sponsors with balance</div>
                        <h4 class="mb-0">{{ number_format(collect($debtorSummary)->where('balance', '>', 0)->count()) }}</h4>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="text-muted small mb-1">Total covered</div>
                        <h4 class="mb-0">₦{{ number_format(collect($debtorSummary)->sum('covered'), 2) }}</h4>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="text-muted small mb-1">Outstanding</div>
                        <h4 class="mb-0 text-warning">₦{{ number_format(collect($debtorSummary)->sum('balance'), 2) }}</h4>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Debtors by plan</h5>
            </div>
            <div class="table-responsive text-nowrap">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Insurance Plan</th>
                            <th class="text-end">Bills</th>
                            <th class="text-end">Covered</th>
                            <th class="text-end">Received</th>
                            <th class="text-end">Balance</th>
                            <th>Status</th>
                            <th width="50"></th>
                        </tr>
                    </thead>
                    <tbody class="table-border-bottom-0">
                        @forelse($debtorSummary as $row)
                            <tr>
                                <td class="fw-medium">{{ $row['plan']?->name ?? 'Unknown plan' }}</td>
                                <td class="text-end">{{ number_format($row['bills']) }}</td>
                                <td class="text-end">₦{{ number_format($row['covered'], 2) }}</td>
                                <td class="text-end text-success">₦{{ number_format($row['paid'], 2) }}</td>
                                <td class="text-end fw-semibold">₦{{ number_format($row['balance'], 2) }}</td>
                                <td>
                                    @if($row['balance'] > 0)
                                        <span class="badge bg-label-warning">Outstanding</span>
                                    @else
                                        <span class="badge bg-label-success">Settled</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="dropdown">
                                        <button type="button" class="btn p-0 dropdown-toggle hide-arrow" data-bs-toggle="dropdown" aria-label="Sponsor actions">
                                            <i class="ti tabler-dots-vertical"></i>
                                        </button>
                                        <div class="dropdown-menu dropdown-menu-end">
                                            <a class="dropdown-item" href="{{ route('app.insurance.bills') }}?mode=insurance&plan_id={{ $row['plan_id'] }}">
                                                <i class="ti tabler-list me-1"></i> View bills
                                            </a>
                                            <a class="dropdown-item" href="{{ route('app.billing.sponsors') }}#plan-{{ $row['plan_id'] }}">
                                                <i class="ti tabler-file-invoice me-1"></i> Sponsor statement
                                            </a>
                                            <a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#global-modal"
                                               data-size="xl" data-url="{{ route('app.billing.sponsors.invoices', $row['plan_id']) }}">
                                                <i class="ti tabler-receipt me-1"></i> Invoices
                                            </a>
                                            <a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#global-modal"
                                               data-size="lg" data-url="{{ route('app.billing.sponsors.payment', $row['plan_id']) }}">
                                                <i class="ti tabler-cash me-1"></i> Record payment
                                            </a>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">No sponsored charges yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card mt-4">
        @include('insurance.partials.filter-bar', ['mode' => 'debtors'])
        @include('insurance.partials.bills-body', ['mode' => 'debtors'])
    </div>
</div>
@endsection
