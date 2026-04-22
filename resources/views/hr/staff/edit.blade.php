@extends('layouts.app')
@section('title', 'Edit — ' . $staff->user->FullName())

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex align-items-center gap-3 mb-4">
        <a href="{{ route('app.hr.staff.show', $staff) }}" class="btn btn-icon btn-label-secondary">
            <i class="ti tabler-arrow-left"></i>
        </a>
        <h4 class="mb-0">Edit — {{ $staff->user->FullName() }}</h4>
    </div>

    <form action="{{ route('app.hr.staff.update', $staff) }}" method="POST">
        @csrf @method('PUT')
        <div class="row g-4">
            {{-- Account Info --}}
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-header"><h6 class="mb-0">Account Information</h6></div>
                    <div class="card-body row g-3">
                        <div class="col-md-6">
                            <label class="form-label">First Name</label>
                            <input type="text" name="firstname" class="form-control" value="{{ old('firstname', $staff->user->firstname) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Last Name</label>
                            <input type="text" name="lastname" class="form-control" value="{{ old('lastname', $staff->user->lastname) }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" value="{{ old('email', $staff->user->email) }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Phone</label>
                            <input type="text" name="phone" class="form-control" value="{{ old('phone', $staff->phone) }}">
                        </div>
                    </div>
                </div>
            </div>

            {{-- Employment --}}
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-header"><h6 class="mb-0">Employment Details</h6></div>
                    <div class="card-body row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Employee ID</label>
                            <input type="text" name="employee_id" class="form-control" value="{{ old('employee_id', $staff->employee_id) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Job Title</label>
                            <input type="text" name="job_title" class="form-control" value="{{ old('job_title', $staff->job_title) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Department</label>
                            <select name="department_id" class="form-select">
                                <option value="">Select Department</option>
                                @foreach($departments as $dept)
                                <option value="{{ $dept->id }}" {{ old('department_id', $staff->department_id) == $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Line Manager</label>
                            <select name="line_manager_id" class="form-select">
                                <option value="">None</option>
                                @foreach($managers as $mgr)
                                <option value="{{ $mgr->id }}" {{ old('line_manager_id', $staff->line_manager_id) == $mgr->id ? 'selected' : '' }}>
                                    {{ $mgr->user->FullName() }} {{ $mgr->job_title ? "({$mgr->job_title})" : '' }}
                                </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Employment Type</label>
                            <select name="employment_type" class="form-select">
                                @foreach(['full_time','part_time','contract','intern'] as $type)
                                <option value="{{ $type }}" {{ old('employment_type', $staff->employment_type) == $type ? 'selected' : '' }}>{{ ucfirst(str_replace('_',' ',$type)) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select">
                                @foreach(['active','inactive','suspended','terminated'] as $s)
                                <option value="{{ $s }}" {{ old('status', $staff->status) == $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Hire Date</label>
                            <input type="date" name="hire_date" class="form-control" value="{{ old('hire_date', $staff->hire_date?->format('Y-m-d')) }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Salary (₦)</label>
                            <input type="number" name="salary" class="form-control" value="{{ old('salary', $staff->salary) }}" step="0.01">
                        </div>
                    </div>
                </div>
            </div>

            {{-- Personal --}}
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
                                @foreach(['male','female','other'] as $g)
                                <option value="{{ $g }}" {{ old('gender', $staff->gender) == $g ? 'selected' : '' }}>{{ ucfirst($g) }}</option>
                                @endforeach
                            </select>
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
                            <input type="text" name="nationality" class="form-control" value="{{ old('nationality', $staff->nationality) }}">
                        </div>
                    </div>
                </div>
            </div>

            {{-- NOK + Bank --}}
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

            <div class="col-12 d-flex justify-content-end gap-2">
                <a href="{{ route('app.hr.staff.show', $staff) }}" class="btn btn-label-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Save Changes</button>
            </div>
        </div>
    </form>
</div>
@endsection
