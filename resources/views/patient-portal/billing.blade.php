@extends('layouts.patient')
@section('title', 'My Bills')

@section('content')
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">My Bills</h5>
    </div>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Service</th>
                    <th>Ref</th>
                    <th>Amount</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($billings as $bill)
                <tr>
                    <td>{{ $bill->created_at->format('d M Y') }}</td>
                    <td>{{ \Illuminate\Support\Str::limit($bill->service, 40) }}</td>
                    <td><small class="text-muted">{{ $bill->bill_ref }}</small></td>
                    <td>₦{{ number_format($bill->amount, 2) }}</td>
                    <td>
                        @if(in_array($bill->status, ['paid', 'void']))
                            <span class="badge bg-label-success">Paid</span>
                        @else
                            <span class="badge bg-label-warning">Unpaid</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="text-center py-4 text-muted">No billing records found.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $billings->links() }}</div>
</div>
@endsection
