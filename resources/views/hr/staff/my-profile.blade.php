@extends('layouts.app')
@section('title', 'My Staff Profile')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    @if(session('success'))
    <div class="alert alert-success alert-dismissible mb-4" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif

    {{-- Header --}}
    <div class="card mb-4">
        <div class="card-body">
            <div class="d-flex align-items-center gap-4">
                <div class="avatar avatar-xl">
                    <span class="avatar-initial rounded-circle bg-label-primary fs-2">
                        {{ strtoupper(substr($staff->user->firstname, 0, 1)) }}{{ strtoupper(substr($staff->user->lastname, 0, 1)) }}
                    </span>
                </div>
                <div class="flex-grow-1">
                    <h4 class="mb-1">{{ $staff->user->FullName() }}</h4>
                    <div class="d-flex flex-wrap gap-3 text-muted small">
                        <span><i class="ti tabler-briefcase me-1"></i>{{ $staff->job_title ?? 'No title' }}</span>
                        <span><i class="ti tabler-building me-1"></i>{{ $staff->department?->name ?? 'No department' }}</span>
                        <span><i class="ti tabler-mail me-1"></i>{{ $staff->user->email }}</span>
                        @if($staff->employee_id)
                        <span><i class="ti tabler-id me-1"></i>{{ $staff->employee_id }}</span>
                        @endif
                    </div>
                </div>
                <span class="badge bg-label-{{ $staff->status_color }} fs-6">{{ ucfirst($staff->status) }}</span>
            </div>
        </div>
    </div>

    {{-- Tabs --}}
    <div class="nav-align-top nav-tabs-shadow">
        <ul class="nav nav-tabs" role="tablist">
            <li class="nav-item">
                <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#profile" type="button">
                    <i class="ti tabler-user me-1"></i> My Profile
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#experience" type="button">
                    <i class="ti tabler-briefcase me-1"></i> Work Experience
                    <span class="badge bg-label-primary ms-1">{{ $staff->workExperiences->count() }}</span>
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#education" type="button">
                    <i class="ti tabler-school me-1"></i> Education
                    <span class="badge bg-label-primary ms-1">{{ $staff->educations->count() }}</span>
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#leaves" type="button">
                    <i class="ti tabler-calendar-off me-1"></i> My Leaves
                </button>
            </li>
        </ul>

        <div class="tab-content">

            {{-- Profile Tab --}}
            <div class="tab-pane fade show active" id="profile">
                <form action="{{ route('app.hr.staff.my-profile.update') }}" method="POST">
                    @csrf @method('PUT')
                    <div class="row g-4">
                        <div class="col-md-6">
                            <div class="card h-100">
                                <div class="card-header"><h6 class="mb-0">Personal Information</h6></div>
                                <div class="card-body row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Date of Birth</label>
                                        <input type="date" name="date_of_birth" class="form-control" value="{{ old('date_of_birth', $staff->date_of_birth?->format('Y-m-d')) }}">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Gender</label>
                                        <select name="gender" class="form-select">
                                            <option value="">Select</option>
                                            @foreach(['male' => 'Male', 'female' => 'Female', 'other' => 'Other'] as $val => $label)
                                            <option value="{{ $val }}" {{ old('gender', $staff->gender) == $val ? 'selected' : '' }}>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Phone</label>
                                        <input type="text" name="phone" class="form-control" value="{{ old('phone', $staff->phone) }}">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Address</label>
                                        <input type="text" name="address" class="form-control" value="{{ old('address', $staff->address) }}">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">State of Origin</label>
                                        <input type="text" name="state_of_origin" class="form-control" value="{{ old('state_of_origin', $staff->state_of_origin) }}">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Nationality</label>
                                        <input type="text" name="nationality" class="form-control" value="{{ old('nationality', $staff->nationality) }}" readonly>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card mb-4">
                                <div class="card-header"><h6 class="mb-0">Next of Kin</h6></div>
                                <div class="card-body row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Name</label>
                                        <input type="text" name="next_of_kin_name" class="form-control" value="{{ old('next_of_kin_name', $staff->next_of_kin_name) }}">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Phone</label>
                                        <input type="text" name="next_of_kin_phone" class="form-control" value="{{ old('next_of_kin_phone', $staff->next_of_kin_phone) }}">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Relationship</label>
                                        <input type="text" name="next_of_kin_relationship" class="form-control" value="{{ old('next_of_kin_relationship', $staff->next_of_kin_relationship) }}">
                                    </div>
                                </div>
                            </div>
                            <div class="card">
                                <div class="card-header"><h6 class="mb-0">Bank Details</h6></div>
                                <div class="card-body row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Bank Name</label>
                                        <input type="text" name="bank_name" class="form-control" value="{{ old('bank_name', $staff->bank_name) }}">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Account Number</label>
                                        <input type="text" name="account_number" class="form-control" value="{{ old('account_number', $staff->account_number) }}">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Account Name</label>
                                        <input type="text" name="account_name" class="form-control" value="{{ old('account_name', $staff->account_name) }}">
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 d-flex justify-content-end">
                            <button type="submit" class="btn btn-primary">Save Changes</button>
                        </div>
                    </div>
                </form>
            </div>

            {{-- Work Experience Tab --}}
            <div class="tab-pane fade" id="experience">
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h6 class="mb-0">Work Experience</h6>
                        <button class="btn btn-sm btn-primary" data-bs-toggle="collapse" data-bs-target="#addExpForm">
                            <i class="ti tabler-plus me-1"></i> Add
                        </button>
                    </div>
                    <div class="collapse" id="addExpForm">
                        <div class="card-body border-bottom bg-light">
                            <form action="{{ route('app.hr.staff.my-profile.experience.store') }}" method="POST">
                                @csrf
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label class="form-label">Company <span class="text-danger">*</span></label>
                                        <input type="text" name="company_name" class="form-control" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Job Title <span class="text-danger">*</span></label>
                                        <input type="text" name="job_title" class="form-control" required>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">Start Date <span class="text-danger">*</span></label>
                                        <input type="date" name="start_date" class="form-control" required>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">End Date</label>
                                        <input type="date" name="end_date" class="form-control">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Description</label>
                                        <textarea name="description" class="form-control" rows="2"></textarea>
                                    </div>
                                    <div class="col-12 d-flex align-items-center gap-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="is_current" value="1" id="is_current_exp">
                                            <label class="form-check-label" for="is_current_exp">Currently working here</label>
                                        </div>
                                        <button type="submit" class="btn btn-primary btn-sm">Save</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover border-top mb-0">
                            <thead>
                                <tr><th>Company</th><th>Job Title</th><th>Period</th><th>Description</th><th></th></tr>
                            </thead>
                            <tbody>
                                @forelse($staff->workExperiences as $exp)
                                <tr>
                                    <td class="fw-medium">{{ $exp->company_name }}</td>
                                    <td>{{ $exp->job_title }}</td>
                                    <td class="text-muted small">{{ $exp->start_date->format('M Y') }} — {{ $exp->is_current ? 'Present' : ($exp->end_date?->format('M Y') ?? '—') }}</td>
                                    <td class="text-muted small">{{ $exp->description ?? '—' }}</td>
                                    <td>
                                        <form action="{{ route('app.hr.staff.experience.destroy', $exp) }}" method="POST" onsubmit="return confirm('Remove?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-icon btn-label-danger"><i class="ti tabler-trash icon-xs"></i></button>
                                        </form>
                                    </td>
                                </tr>
                                @empty
                                <tr><td colspan="5" class="text-center text-muted py-4">No work experience recorded.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Education Tab --}}
            <div class="tab-pane fade" id="education">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h6 class="mb-0">Education</h6>
                        <button class="btn btn-sm btn-primary" data-bs-toggle="collapse" data-bs-target="#addEduForm">
                            <i class="ti tabler-plus me-1"></i> Add
                        </button>
                    </div>
                    <div class="collapse" id="addEduForm">
                        <div class="card-body border-bottom bg-light">
                            <form action="{{ route('app.hr.staff.my-profile.education.store') }}" method="POST">
                                @csrf
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label class="form-label">Institution <span class="text-danger">*</span></label>
                                        <input type="text" name="institution" class="form-control" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Degree / Certificate <span class="text-danger">*</span></label>
                                        <input type="text" name="degree" class="form-control" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Field of Study</label>
                                        <input type="text" name="field_of_study" class="form-control">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">Start Year <span class="text-danger">*</span></label>
                                        <input type="number" name="start_year" class="form-control" min="1950" max="{{ date('Y') }}" required>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">End Year</label>
                                        <input type="number" name="end_year" class="form-control" min="1950" max="{{ date('Y') + 10 }}">
                                    </div>
                                    <div class="col-md-6 d-flex align-items-end gap-3">
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="checkbox" name="is_current" value="1" id="is_current_edu">
                                            <label class="form-check-label" for="is_current_edu">Currently studying</label>
                                        </div>
                                        <button type="submit" class="btn btn-primary btn-sm mb-2">Save</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover border-top mb-0">
                            <thead>
                                <tr><th>Institution</th><th>Degree</th><th>Field of Study</th><th>Period</th><th></th></tr>
                            </thead>
                            <tbody>
                                @forelse($staff->educations as $edu)
                                <tr>
                                    <td class="fw-medium">{{ $edu->institution }}</td>
                                    <td>{{ $edu->degree }}</td>
                                    <td class="text-muted">{{ $edu->field_of_study ?? '—' }}</td>
                                    <td class="text-muted small">{{ $edu->start_year }} — {{ $edu->is_current ? 'Present' : ($edu->end_year ?? '—') }}</td>
                                    <td>
                                        <form action="{{ route('app.hr.staff.education.destroy', $edu) }}" method="POST" onsubmit="return confirm('Remove?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-icon btn-label-danger"><i class="ti tabler-trash icon-xs"></i></button>
                                        </form>
                                    </td>
                                </tr>
                                @empty
                                <tr><td colspan="5" class="text-center text-muted py-4">No education records.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Leaves Tab --}}
            <div class="tab-pane fade" id="leaves">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h6 class="mb-0">My Leave Requests</h6>
                        <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#newLeaveModal">
                            <i class="ti tabler-plus me-1"></i> New Request
                        </button>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover border-top mb-0">
                            <thead>
                                <tr><th>Type</th><th>From</th><th>To</th><th>Days</th><th>Status</th><th>Review Note</th><th></th></tr>
                            </thead>
                            <tbody>
                                @forelse($staff->leaveRequests as $leave)
                                <tr>
                                    <td><span class="badge bg-label-info">{{ ucfirst($leave->type) }}</span></td>
                                    <td>{{ $leave->start_date->format('d M Y') }}</td>
                                    <td>{{ $leave->end_date->format('d M Y') }}</td>
                                    <td>{{ $leave->days }}</td>
                                    <td><span class="badge bg-label-{{ $leave->status_color }}">{{ ucfirst($leave->status) }}</span></td>
                                    <td class="text-muted small">{{ $leave->review_note ?? '—' }}</td>
                                    <td>
                                        @if($leave->status === 'pending')
                                        <form action="{{ route('app.hr.leaves.cancel', $leave) }}" method="POST" onsubmit="return confirm('Cancel this request?')">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-icon btn-label-danger" title="Cancel">
                                                <i class="ti tabler-x icon-xs"></i>
                                            </button>
                                        </form>
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                <tr><td colspan="7" class="text-center text-muted py-4">No leave requests yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

{{-- New Leave Request Modal --}}
<div class="modal fade" id="newLeaveModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">New Leave Request</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('app.hr.leaves.store') }}" method="POST">
                @csrf
                <div class="modal-body row g-3">
                    <div class="col-12">
                        <label class="form-label">Leave Type <span class="text-danger">*</span></label>
                        <select name="type" class="form-select" required>
                            @foreach(['annual' => 'Annual Leave', 'sick' => 'Sick Leave', 'maternity' => 'Maternity Leave', 'paternity' => 'Paternity Leave', 'unpaid' => 'Unpaid Leave', 'other' => 'Other'] as $val => $label)
                            <option value="{{ $val }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Start Date <span class="text-danger">*</span></label>
                        <input type="date" name="start_date" class="form-control" min="{{ date('Y-m-d') }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">End Date <span class="text-danger">*</span></label>
                        <input type="date" name="end_date" class="form-control" min="{{ date('Y-m-d') }}" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Reason</label>
                        <textarea name="reason" class="form-control" rows="3" placeholder="Optional..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Submit Request</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
