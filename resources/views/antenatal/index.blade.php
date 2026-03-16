@extends('layouts.app')

@section('title', 'Antenatal Enrollments')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="card">
        <div class="card-header border-bottom">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="card-title mb-0">Antenatal Enrollments</h5>
            </div>
            
            <!-- Tabs -->
            <ul class="nav nav-tabs" role="tablist">
                <li class="nav-item">
                    <a class="nav-link {{ $status === 'active' ? 'active' : '' }}" 
                       href="{{ route('app.antenatal-enrollments.index', array_merge(request()->query(), ['status' => 'active'])) }}">
                        <i class="ti tabler-check me-1"></i> Active
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ $status === 'completed' ? 'active' : '' }}" 
                       href="{{ route('app.antenatal-enrollments.index', array_merge(request()->query(), ['status' => 'completed'])) }}">
                        <i class="ti tabler-circle-check me-1"></i> Completed
                    </a>
                </li>
            </ul>
        </div>

        <div class="card-body">
            <!-- Filters -->
            <form method="GET" action="{{ route('app.antenatal-enrollments.index') }}" class="mb-4">
                <div class="row g-3">
                    <div class="col-md-4">
                        <input type="text" name="search" class="form-control" 
                               placeholder="Search by patient name or hospital no..." 
                               value="{{ $search }}">
                    </div>
                    <div class="col-md-3">
                        <select name="package_id" class="form-select">
                            <option value="">All Packages</option>
                            @foreach($packages as $package)
                                <option value="{{ $package->id }}" {{ $package_id == $package->id ? 'selected' : '' }}>
                                    {{ $package->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <input type="hidden" name="status" value="{{ $status }}">
                    <div class="col-md-5">
                        <button type="submit" class="btn btn-primary me-2">
                            <i class="ti tabler-search me-1"></i> Filter
                        </button>
                        <a href="{{ route('app.antenatal-enrollments.index') }}" class="btn btn-label-secondary">
                            <i class="ti tabler-x me-1"></i> Clear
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
                            <th>Package</th>
                            <th>Enrolled Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($enrollments as $enrollment)
                            <tr>
                                <td>
                                    <div class="d-flex justify-content-start align-items-center">
                                        <div class="avatar-wrapper me-3">
                                            <div class="avatar avatar-sm">
                                                <span class="avatar-initial rounded-circle bg-label-primary">{{ substr($enrollment->patient->user->FullName(), 0, 1) }}</span>
                                            </div>
                                        </div>
                                        <div class="d-flex flex-column">
                                            <a href="{{ route('app.antenatal-enrollments.show', $enrollment->id) }}" class="text-heading text-truncate fw-medium">
                                                {{ $enrollment->patient->user->FullName() }}
                                            </a>
                                            <small class="text-muted">{{ $enrollment->patient->hospital_no }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $enrollment->package->name }}</td>
                                <td>{{ $enrollment->start_date->format('M d, Y') }}</td>
                                <td>
                                    <a href="{{ route('app.antenatal-enrollments.show', $enrollment->id) }}" class="btn btn-sm btn-primary">
                                        <i class="icon-base ti tabler-eye icon-xs me-1"></i> View
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted py-5">
                                    No {{ $status }} enrollments found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            @if($enrollments->hasPages())
            <div class="mt-4">
                {{ $enrollments->links() }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
