@extends('layouts.patient')
@section('title', 'Lab Results')

@section('content')
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">My Lab Results</h5>
    </div>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Test</th>
                    <th>Status</th>
                    <th>Result</th>
                </tr>
            </thead>
            <tbody>
                @forelse($labRequests as $req)
                <tr>
                    <td>{{ $req->created_at->format('d M Y') }}</td>
                    <td>{{ $req->labTest->name ?? $req->test_name ?? '—' }}</td>
                    <td>
                        @php
                            $badge = match($req->status ?? '') {
                                'completed', 'approved' => 'bg-label-success',
                                'pending'               => 'bg-label-warning',
                                'rejected'              => 'bg-label-danger',
                                default                 => 'bg-label-secondary',
                            };
                        @endphp
                        <span class="badge {{ $badge }} text-capitalize">{{ $req->status ?? 'Pending' }}</span>
                    </td>
                    <td>
                        @if($req->results && $req->results->isNotEmpty())
                            <span class="text-success"><i class="ti tabler-check me-1"></i>Available</span>
                        @else
                            <span class="text-muted">Awaiting results</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="4" class="text-center py-4 text-muted">No lab requests found.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $labRequests->links() }}</div>
</div>
@endsection
