@extends('layouts.app')

@section('title', 'Admissions')

@section('content')
@php($tab = in_array(request('tab'), ['requests', 'beds'], true) ? request('tab') : 'list')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="card">
        <div class="card-header border-bottom">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="card-title mb-0">Admissions</h5>
            </div>

            <!-- Tabs -->
            <ul class="nav nav-tabs" role="tablist">
                <li class="nav-item">
                    <a class="nav-link {{ $tab === 'requests' ? 'active' : '' }}"
                          href="{{ route('app.admissions.index', ['tab' => 'requests']) }}">
                          <i class="ti tabler-clock me-1"></i> Requests (Inbound)
                          @if(($requests ?? collect())->isNotEmpty())
                              <span class="badge bg-label-warning ms-1">{{ $requests->count() }}</span>
                          @endif
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ $tab === 'list' && $status !== 'discharged' ? 'active' : '' }}"
                       href="{{ route('app.admissions.index', ['status' => 'admitted']) }}">
                        <i class="ti tabler-user-check me-1"></i> Active Admissions
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ $tab === 'list' && $status === 'discharged' ? 'active' : '' }}"
                       href="{{ route('app.admissions.index', ['status' => 'discharged']) }}">
                        <i class="ti tabler-user-x me-1"></i> Discharged
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ $tab === 'beds' ? 'active' : '' }}"
                       href="{{ route('app.admissions.index', ['tab' => 'beds']) }}">
                        <i class="ti tabler-bed me-1"></i> Bed Status
                    </a>
                </li>
            </ul>
        </div>

        @if($tab === 'requests')
            <div class="card-body" id="requests-table">
                @include('admissions.partials.requests', ['requests' => $requests])
            </div>
        @elseif($tab === 'beds')
            <div class="card-body">
                <p></p>
                <form method="GET" action="{{ route('app.admissions.index') }}" class="row g-3 mb-4">
                    <input type="hidden" name="tab" value="beds">
                    <div class="col-md-4">
                        <select name="beds_ward_id" class="form-select" onchange="this.form.submit()">
                            <option value="">All Wards</option>
                            @foreach($wards as $ward)
                                <option value="{{ $ward->id }}" {{ request('beds_ward_id') == $ward->id ? 'selected' : '' }}>
                                    {{ $ward->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </form>
                @include('admissions.partials.bed-status', ['bedRows' => $bedRows])
            </div>
        @else
        <div class="card-body">
            <!-- Filters — auto-submit on change/input -->
            <form method="GET" action="{{ route('app.admissions.index') }}" class="mb-4" id="admissions-filter-form">
                <input type="hidden" name="status" value="{{ $status }}">
                <div class="row g-3">
                    <div class="col-md-4"
                         x-data="{}"
                         x-init="
                             const input = $el.querySelector('input');
                             let timer;
                             input.addEventListener('input', () => {
                                 clearTimeout(timer);
                                 timer = setTimeout(() => document.getElementById('admissions-filter-form').submit(), 400);
                             });
                         ">
                        <input type="text" name="search" class="form-control"
                               placeholder="Search by patient name or hospital no..."
                               value="{{ $search }}">
                    </div>
                    <div class="col-md-3">
                        <select name="ward_id" class="form-select"
                                onchange="document.getElementById('admissions-filter-form').submit()">
                            <option value="">All Wards</option>
                            @foreach($wards as $ward)
                                <option value="{{ $ward->id }}" {{ $ward_id == $ward->id ? 'selected' : '' }}>
                                    {{ $ward->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-5 d-flex align-items-end">
                        <a href="{{ route('app.admissions.index', ['status' => $status]) }}" class="btn btn-label-secondary">
                            <i class="ti tabler-x me-1"></i> Clear Filters
                        </a>
                    </div>
                </div>
            </form>

            <!-- Table -->
            <div class="table-responsive">
                <table class="table table-hover border-top">
                    <thead>
                        <tr>
                            <th>Patient</th>
                            <th>Hospital No</th>
                            <th>Ward</th>
                            <th>Bed</th>
                            <th>{{ $status === 'admitted' ? 'Admitted At' : 'Discharged At' }}</th>
                            @if($status === 'discharged')
                                <th>Outcome</th>
                            @endif
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($admissions as $admission)
                        <tr>
                            <td>{{ $admission->patient->user->FullName() }}</td>
                            <td>{{ $admission->patient->hospital_no }}</td>
                            <td>{{ $admission->ward?->name ?? '—' }}</td>
                            <td>{{ $admission->bed?->name ?? '—' }}</td>
                            <td>
                                @if($status === 'admitted')
                                    {{ $admission->admitted_at->format('d M Y H:i') }}
                                @else
                                    {{ $admission->discharged_at ? $admission->discharged_at->format('d M Y H:i') : 'N/A' }}
                                @endif
                            </td>
                            @if($status === 'discharged')
                                <td>
                                    @if($admission->outcome)
                                        <span class="badge bg-label-secondary">{{ \App\Models\Admission::OUTCOMES[$admission->outcome] ?? ucfirst($admission->outcome) }}</span>
                                    @else
                                        —
                                    @endif
                                </td>
                            @endif
                            <td>
                                <a href="{{ route('app.admissions.show', $admission->id) }}" class="btn btn-sm btn-primary">
                                    <i class="icon-base ti tabler-user-check icon-xs me-1"></i> View
                                </a>
                                @if($status === 'discharged')
                                    <a href="{{ route('app.admissions.certificate', $admission->id) }}" target="_blank" class="btn btn-sm btn-label-success">
                                        <i class="icon-base ti tabler-certificate icon-xs me-1"></i> Certificate
                                    </a>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="{{ $status === 'discharged' ? 7 : 6 }}" class="text-center text-muted py-5">
                                No {{ $status === 'admitted' ? 'active' : 'discharged' }} admissions found.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            @if($admissions->hasPages())
            <div class="mt-4">
                {{ $admissions->links() }}
            </div>
            @endif
        </div>
        @endif
    </div>
</div>
@endsection
