@extends('layouts.app')
@section('title', 'Wallet Transactions — ' . $patient->user->FullName())
@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="mb-1">Wallet Transactions</h4>
            <p class="text-muted mb-0">{{ $patient->user->FullName() }}</p>
        </div>
        <a href="{{ route('app.patients.show', $patient->id) }}" class="btn btn-label-secondary">
            <i class="ti tabler-arrow-left me-1"></i> Back to Profile
        </a>
    </div>

    <!-- Balance card -->
    <div class="row g-4 mb-4">
        <div class="col-md-3">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="avatar avatar-md me-3 bg-label-primary">
                            <i class="ti tabler-wallet icon-md"></i>
                        </div>
                        <div>
                            <small class="text-muted d-block">Current Balance</small>
                            <h4 class="mb-0">₦{{ number_format($wallet?->balance ?? 0, 2) }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @if(($wallet?->credit_limit ?? 0) > 0)
        <div class="col-md-3">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="avatar avatar-md me-3 bg-label-warning">
                            <i class="ti tabler-credit-card icon-md"></i>
                        </div>
                        <div>
                            <small class="text-muted d-block">Credit Limit</small>
                            <h4 class="mb-0">₦{{ number_format($wallet->credit_limit, 2) }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="avatar avatar-md me-3 bg-label-danger">
                            <i class="ti tabler-receipt icon-md"></i>
                        </div>
                        <div>
                            <small class="text-muted d-block">Credit Used</small>
                            <h4 class="mb-0">₦{{ number_format($wallet->credit_used, 2) }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="avatar avatar-md me-3 bg-label-success">
                            <i class="ti tabler-circle-check icon-md"></i>
                        </div>
                        <div>
                            <small class="text-muted d-block">Available Credit</small>
                            <h4 class="mb-0">₦{{ number_format($wallet->available_credit, 2) }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endif
    </div>

    <!-- Transactions table -->
    <div class="card">
        <div class="card-header d-flex align-items-center justify-content-between">
            <h5 class="mb-0">All Transactions</h5>
        </div>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Reference</th>
                        <th>Type</th>
                        <th>Payment Method</th>
                        <th>Cash Point</th>
                        <th>Notes</th>
                        <th class="text-end">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transactions as $txn)
                    <tr>
                        <td>{{ $txn->created_at->format('d M Y H:i') }}</td>
                        <td><code class="small">{{ $txn->transaction_id }}</code></td>
                        <td>
                            <span class="badge bg-label-{{ $txn->transaction_type === 'credit' ? 'success' : ($txn->transaction_type === 'credit_used' ? 'warning' : ($txn->transaction_type === 'credit_settlement' ? 'info' : 'danger')) }}">
                                {{ match($txn->transaction_type) {
                                    'credit' => 'Top Up',
                                    'debit' => 'Payment',
                                    'credit_used' => 'Credit Used',
                                    'credit_settlement' => 'Credit Settled',
                                    default => ucfirst($txn->transaction_type)
                                } }}
                            </span>
                        </td>
                        <td>{{ $txn->payment_method ?? '—' }}</td>
                        <td>{{ $txn->cashPoint?->name ?? '—' }}</td>
                        <td class="text-muted small">{{ $txn->notes ?? '—' }}</td>
                        <td class="text-end fw-semibold {{ in_array($txn->transaction_type, ['credit', 'credit_settlement']) ? 'text-success' : 'text-danger' }}">
                            {{ in_array($txn->transaction_type, ['credit', 'credit_settlement']) ? '+' : '-' }}₦{{ number_format($txn->transaction_amount, 2) }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">No transactions found.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($transactions instanceof \Illuminate\Pagination\LengthAwarePaginator)
        <div class="card-footer">
            {{ $transactions->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
