@extends('layouts.app')
@section('title', 'Add Staff Profile')

@push('css')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
@endpush

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex align-items-center gap-3 mb-4">
        <a href="{{ route('app.hr.staff.index') }}" class="btn btn-icon btn-label-secondary">
            <i class="ti tabler-arrow-left"></i>
        </a>
        <h4 class="mb-0">Add Staff Profile</h4>
    </div>

    @if($errors->any())
    <div class="alert alert-danger mb-4">
        <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
    @endif

    <form action="{{ route('app.hr.staff.store') }}" method="POST">
        @csrf
        <div class="row g-4">

            {{-- User Selection --}}
            <div class="col-12">
                <div class="card">
                    <div class="card-header"><h6 class="mb-0">Select User <span class="text-danger">*</span></h6></div>
                    <div class="card-body">
                        <select name="user_id" id="user-select" class="form-select @error('user_id') is-invalid @enderror" style="width:100%" required>
                            <option value="">Search and select a user...</option>
                            @foreach($users as $user)
                            <option value="{{ $user->id }}" {{ old('user_id') == $user->id ? 'selected' : '' }}>
                                {{ $user->FullName() }} — {{ $user->email }}
                            </option>
                            @endforeach
                        </select>
                        @error('user_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">Only users without an existing staff profile are listed.</div>
                    </div>
                </div>
            </div>

            {{-- Employment Info --}}
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-header"><h6 class="mb-0">Employment Details</h6></div>
                    <div class="card-body row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Employee ID</label>
                            <input type="text" name="employee_id" class="form-control" value="{{ old('employee_id') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Job Title</label>
                            <input type="text" name="job_title" class="form-control" value="{{ old('job_title') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Department</label>
                            <select name="department_id" class="form-select">
                                <option value="">Select Department</option>
                                @foreach($departments as $dept)
                                <option value="{{ $dept->id }}" {{ old('department_id') == $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Employment Type <span class="text-danger">*</span></label>
                            <select name="employment_type" class="form-select" required>
                                @foreach(['full_time' => 'Full Time', 'part_time' => 'Part Time', 'contract' => 'Contract', 'intern' => 'Intern'] as $val => $label)
                                <option value="{{ $val }}" {{ old('employment_type') == $val ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select">
                                @foreach(['active' => 'Active', 'inactive' => 'Inactive', 'suspended' => 'Suspended', 'terminated' => 'Terminated'] as $val => $label)
                                <option value="{{ $val }}" {{ old('status', 'active') == $val ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Hire Date</label>
                            <input type="date" name="hire_date" class="form-control" value="{{ old('hire_date') }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Salary (₦)</label>
                            <input type="number" name="salary" class="form-control" value="{{ old('salary') }}" step="0.01">
                        </div>
                    </div>
                </div>
            </div>

            {{-- Personal Info --}}
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-header"><h6 class="mb-0">Personal Information</h6></div>
                    <div class="card-body row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Date of Birth</label>
                            <input type="date" name="date_of_birth" class="form-control" value="{{ old('date_of_birth') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Gender</label>
                            <select name="gender" class="form-select">
                                <option value="">Select</option>
                                @foreach(['male' => 'Male', 'female' => 'Female', 'other' => 'Other'] as $val => $label)
                                <option value="{{ $val }}" {{ old('gender') == $val ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Phone</label>
                            <input type="text" name="phone" class="form-control" value="{{ old('phone') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">State of Origin</label>
                            <input type="text" name="state_of_origin" class="form-control" value="{{ old('state_of_origin') }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Address</label>
                            <input type="text" name="address" class="form-control" value="{{ old('address') }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Nationality</label>
                            <input type="text" name="nationality" class="form-control" value="{{ old('nationality', 'Nigerian') }}">
                        </div>
                    </div>
                </div>
            </div>

            {{-- Next of Kin --}}
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-header"><h6 class="mb-0">Next of Kin</h6></div>
                    <div class="card-body row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Name</label>
                            <input type="text" name="next_of_kin_name" class="form-control" value="{{ old('next_of_kin_name') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Phone</label>
                            <input type="text" name="next_of_kin_phone" class="form-control" value="{{ old('next_of_kin_phone') }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Relationship</label>
                            <input type="text" name="next_of_kin_relationship" class="form-control" value="{{ old('next_of_kin_relationship') }}">
                        </div>
                    </div>
                </div>
            </div>

            {{-- Bank Details --}}
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-header"><h6 class="mb-0">Bank Details</h6></div>
                    <div class="card-body row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Bank Name</label>
                            <input type="text" name="bank_name" class="form-control" value="{{ old('bank_name') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Account Number</label>
                            <input type="text" name="account_number" class="form-control" value="{{ old('account_number') }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Account Name</label>
                            <input type="text" name="account_name" class="form-control" value="{{ old('account_name') }}">
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 d-flex justify-content-end gap-2">
                <a href="{{ route('app.hr.staff.index') }}" class="btn btn-label-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Create Staff Profile</button>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function () {
    $('#user-select').select2({
        placeholder: 'Search by name or email...',
        allowClear: true,
        width: '100%'
    });
});
</script>
@endpush
