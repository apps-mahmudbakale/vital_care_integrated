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
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($labRequests as $req)
                <tr>
                    <td>{{ $req->created_at->format('d M Y') }}</td>
                    <td>{{ $req->test->name ?? '—' }}</td>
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
                        @if($req->result && $req->result->is_approved)
                            <span class="text-success"><i class="ti tabler-circle-check me-1"></i>Ready</span>
                        @elseif($req->result)
                            <span class="text-warning"><i class="ti tabler-clock me-1"></i>Pending approval</span>
                        @else
                            <span class="text-muted"><i class="ti tabler-hourglass me-1"></i>Awaiting results</span>
                        @endif
                    </td>
                    <td>
                        @if($req->result && $req->result->is_approved)
                            <a href="{{ route('patient.lab-results.print', $req->id) }}" target="_blank"
                               class="btn btn-sm btn-outline-primary">
                                <i class="ti tabler-printer me-1"></i>Print
                            </a>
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
