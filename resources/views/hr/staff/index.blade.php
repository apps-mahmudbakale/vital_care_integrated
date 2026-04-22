@extends('layouts.app')
@section('title', 'HR — Staff')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    @if(session('success'))
    <div class="alert alert-success alert-dismissible mb-4" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="mb-0">Staff Directory</h4>
        <a href="{{ route('app.hr.staff.create') }}" class="btn btn-primary">
            <i class="ti tabler-plus me-1"></i> Add Staff
        </a>
    </div>

    {{-- Filters --}}
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label">Search</label>
                    <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Name...">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Department</label>
                    <select name="department_id" class="form-select">
                        <option value="">All Departments</option>
                        @foreach($departments as $dept)
                        <option value="{{ $dept->id }}" {{ request('department_id') == $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="">All</option>
                        <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Active</option>
                        <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>Inactive</option>
                        <option value="suspended" {{ request('status') == 'suspended' ? 'selected' : '' }}>Suspended</option>
                        <option value="terminated" {{ request('status') == 'terminated' ? 'selected' : '' }}>Terminated</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="{{ route('app.hr.staff.index') }}" class="btn btn-label-secondary">Clear</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover border-top mb-0">
                <thead>
                    <tr>
                        <th>Staff</th>
                        <th>Employee ID</th>
                        <th>Job Title</th>
                        <th>Department</th>
                        <th>Type</th>
                        <th>Hire Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($staff as $member)
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="avatar avatar-sm">
                                    <span class="avatar-initial rounded-circle bg-label-primary">
                                        {{ strtoupper(substr($member->user->firstname, 0, 1)) }}{{ strtoupper(substr($member->user->lastname, 0, 1)) }}
                                    </span>
                                </div>
                                <div>
                                    <span class="fw-medium">{{ $member->user->FullName() }}</span>
                                    <div class="small text-muted">{{ $member->user->email }}</div>
                                </div>
                            </div>
                        </td>
                        <td><small class="text-muted">{{ $member->employee_id ?? '—' }}</small></td>
                        <td>{{ $member->job_title ?? '—' }}</td>
                        <td>{{ $member->department?->name ?? '—' }}</td>
                        <td><span class="badge bg-label-info">{{ ucfirst(str_replace('_', ' ', $member->employment_type)) }}</span></td>
                        <td>{{ $member->hire_date?->format('d M Y') ?? '—' }}</td>
                        <td><span class="badge bg-label-{{ $member->status_color }}">{{ ucfirst($member->status) }}</span></td>
                        <td>
                            <div class="d-inline-block">
                                <a href="javascript:;" class="btn btn-sm btn-icon dropdown-toggle hide-arrow" data-bs-toggle="dropdown">
                                    <i class="ti tabler-dots-vertical icon-md"></i>
                                </a>
                                <div class="dropdown-menu dropdown-menu-end m-0">
                                    <a href="{{ route('app.hr.staff.show', $member) }}" class="dropdown-item">
                                        <i class="ti tabler-eye icon-xs me-2"></i> View Profile
                                    </a>
                                    <a href="{{ route('app.hr.staff.edit', $member) }}" class="dropdown-item">
                                        <i class="ti tabler-edit icon-xs me-2"></i> Edit
                                    </a>
                                    <form action="{{ route('app.hr.staff.destroy', $member) }}" method="POST" class="d-inline" onsubmit="return confirm('Remove this staff member?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="dropdown-item text-danger">
                                            <i class="ti tabler-trash icon-xs me-2"></i> Delete
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-5">No staff members found.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $staff->links() }}</div>
    </div>
</div>
@endsection
