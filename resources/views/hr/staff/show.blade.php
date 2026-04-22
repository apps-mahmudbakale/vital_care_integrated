@extends('layouts.app')
@section('title', $staff->user->FullName() . ' — Staff Profile')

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
                <div class="d-flex gap-2">
                    <span class="badge bg-label-{{ $staff->status_color }} fs-6">{{ ucfirst($staff->status) }}</span>
                    <a href="{{ route('app.hr.staff.edit', $staff) }}" class="btn btn-primary btn-sm">
                        <i class="ti tabler-edit me-1"></i> Edit
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- Tabs --}}
    <div class="nav-align-top nav-tabs-shadow">
        <ul class="nav nav-tabs" role="tablist">
            <li class="nav-item">
                <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#profile" type="button">
                    <i class="ti tabler-user me-1"></i> Profile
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
        </ul>

        <div class="tab-content">

            {{-- Profile Tab --}}
            <div class="tab-pane fade show active" id="profile">
                <div class="row g-4">
                    <div class="col-md-6">
                        <div class="card h-100">
                            <div class="card-header"><h6 class="mb-0">Personal Information</h6></div>
                            <div class="card-body">
                                <ul class="list-unstyled mb-0">
                                    <li class="d-flex align-items-center mb-3"><i class="ti tabler-calendar me-2 text-muted"></i><span class="fw-medium me-2">Date of Birth:</span>{{ $staff->date_of_birth?->format('d M Y') ?? '—' }} {{ $staff->age ? "($staff->age)" : '' }}</li>
                                    <li class="d-flex align-items-center mb-3"><i class="ti tabler-gender-male me-2 text-muted"></i><span class="fw-medium me-2">Gender:</span>{{ ucfirst($staff->gender ?? '—') }}</li>
                                    <li class="d-flex align-items-center mb-3"><i class="ti tabler-phone me-2 text-muted"></i><span class="fw-medium me-2">Phone:</span>{{ $staff->phone ?? '—' }}</li>
                                    <li class="d-flex align-items-center mb-3"><i class="ti tabler-home me-2 text-muted"></i><span class="fw-medium me-2">Address:</span>{{ $staff->address ?? '—' }}</li>
                                    <li class="d-flex align-items-center mb-3"><i class="ti tabler-map-pin me-2 text-muted"></i><span class="fw-medium me-2">State of Origin:</span>{{ $staff->state_of_origin ?? '—' }}</li>
                                    <li class="d-flex align-items-center mb-0"><i class="ti tabler-flag me-2 text-muted"></i><span class="fw-medium me-2">Nationality:</span>{{ $staff->nationality }}</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card mb-4">
                            <div class="card-header"><h6 class="mb-0">Employment Details</h6></div>
                            <div class="card-body">
                                <ul class="list-unstyled mb-0">
                                    <li class="d-flex align-items-center mb-3"><i class="ti tabler-calendar-check me-2 text-muted"></i><span class="fw-medium me-2">Hire Date:</span>{{ $staff->hire_date?->format('d M Y') ?? '—' }}</li>
                                    <li class="d-flex align-items-center mb-3"><i class="ti tabler-clock me-2 text-muted"></i><span class="fw-medium me-2">Type:</span>{{ ucfirst(str_replace('_', ' ', $staff->employment_type)) }}</li>
                                    <li class="d-flex align-items-center mb-0"><i class="ti tabler-currency-naira me-2 text-muted"></i><span class="fw-medium me-2">Salary:</span>{{ $staff->salary ? '₦' . number_format($staff->salary, 2) : '—' }}</li>
                                </ul>
                            </div>
                        </div>
                        <div class="card">
                            <div class="card-header"><h6 class="mb-0">Next of Kin</h6></div>
                            <div class="card-body">
                                <ul class="list-unstyled mb-0">
                                    <li class="d-flex align-items-center mb-3"><i class="ti tabler-user me-2 text-muted"></i><span class="fw-medium me-2">Name:</span>{{ $staff->next_of_kin_name ?? '—' }}</li>
                                    <li class="d-flex align-items-center mb-3"><i class="ti tabler-phone me-2 text-muted"></i><span class="fw-medium me-2">Phone:</span>{{ $staff->next_of_kin_phone ?? '—' }}</li>
                                    <li class="d-flex align-items-center mb-0"><i class="ti tabler-heart me-2 text-muted"></i><span class="fw-medium me-2">Relationship:</span>{{ $staff->next_of_kin_relationship ?? '—' }}</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    @if($staff->bank_name || $staff->account_number)
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header"><h6 class="mb-0">Bank Details</h6></div>
                            <div class="card-body row g-3">
                                <div class="col-md-4"><span class="text-muted small d-block">Bank</span><strong>{{ $staff->bank_name ?? '—' }}</strong></div>
                                <div class="col-md-4"><span class="text-muted small d-block">Account Number</span><strong>{{ $staff->account_number ?? '—' }}</strong></div>
                                <div class="col-md-4"><span class="text-muted small d-block">Account Name</span><strong>{{ $staff->account_name ?? '—' }}</strong></div>
                            </div>
                        </div>
                    </div>
                    @endif
                </div>
            </div>

            {{-- Work Experience Tab --}}
            <div class="tab-pane fade" id="experience">
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h6 class="mb-0">Work Experience</h6>
                        <button class="btn btn-sm btn-primary" data-bs-toggle="collapse" data-bs-target="#addExperienceForm">
                            <i class="ti tabler-plus me-1"></i> Add
                        </button>
                    </div>
                    <div class="collapse" id="addExperienceForm">
                        <div class="card-body border-bottom bg-light">
                            <form action="{{ route('app.hr.staff.experience.store', $staff) }}" method="POST">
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
                                <tr>
                                    <th>Company</th>
                                    <th>Job Title</th>
                                    <th>Period</th>
                                    <th>Description</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($staff->workExperiences as $exp)
                                <tr>
                                    <td class="fw-medium">{{ $exp->company_name }}</td>
                                    <td>{{ $exp->job_title }}</td>
                                    <td class="text-muted small">
                                        {{ $exp->start_date->format('M Y') }} —
                                        {{ $exp->is_current ? 'Present' : ($exp->end_date?->format('M Y') ?? '—') }}
                                    </td>
                                    <td class="text-muted small">{{ $exp->description ?? '—' }}</td>
                                    <td>
                                        <form action="{{ route('app.hr.staff.experience.destroy', $exp) }}" method="POST" onsubmit="return confirm('Remove this experience?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-icon btn-label-danger">
                                                <i class="ti tabler-trash icon-xs"></i>
                                            </button>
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
                        <button class="btn btn-sm btn-primary" data-bs-toggle="collapse" data-bs-target="#addEducationForm">
                            <i class="ti tabler-plus me-1"></i> Add
                        </button>
                    </div>
                    <div class="collapse" id="addEducationForm">
                        <div class="card-body border-bottom bg-light">
                            <form action="{{ route('app.hr.staff.education.store', $staff) }}" method="POST">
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
                                <tr>
                                    <th>Institution</th>
                                    <th>Degree</th>
                                    <th>Field of Study</th>
                                    <th>Period</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($staff->educations as $edu)
                                <tr>
                                    <td class="fw-medium">{{ $edu->institution }}</td>
                                    <td>{{ $edu->degree }}</td>
                                    <td class="text-muted">{{ $edu->field_of_study ?? '—' }}</td>
                                    <td class="text-muted small">
                                        {{ $edu->start_year }} — {{ $edu->is_current ? 'Present' : ($edu->end_year ?? '—') }}
                                    </td>
                                    <td>
                                        <form action="{{ route('app.hr.staff.education.destroy', $edu) }}" method="POST" onsubmit="return confirm('Remove this record?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-icon btn-label-danger">
                                                <i class="ti tabler-trash icon-xs"></i>
                                            </button>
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

        </div>
    </div>
</div>
@endsection
