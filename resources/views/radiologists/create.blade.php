@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="mb-4">
        <a href="{{ route('app.radiologists.index') }}" class="btn btn-sm btn-secondary">
            <i class="ti tabler-arrow-left"></i> Back to Radiologists
        </a>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="mb-0">Add New Radiologist</h4>
                </div>
                <div class="card-body">
                    <form action="{{ route('app.radiologists.store') }}" method="POST">
                        @csrf

                        {{-- User Account --}}
                        <h6 class="text-muted text-uppercase fw-semibold mb-3" style="font-size:.75rem;letter-spacing:.05em;">User Account</h6>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="firstname" class="form-label">First Name <span class="text-danger">*</span></label>
                                    <input type="text" name="firstname" id="firstname"
                                           class="form-control @error('firstname') is-invalid @enderror"
                                           value="{{ old('firstname') }}" required>
                                    @error('firstname')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="lastname" class="form-label">Last Name <span class="text-danger">*</span></label>
                                    <input type="text" name="lastname" id="lastname"
                                           class="form-control @error('lastname') is-invalid @enderror"
                                           value="{{ old('lastname') }}" required>
                                    @error('lastname')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                                    <input type="email" name="email" id="email"
                                           class="form-control @error('email') is-invalid @enderror"
                                           value="{{ old('email') }}" required>
                                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="phone" class="form-label">Phone</label>
                                    <input type="tel" name="phone" id="phone"
                                           class="form-control @error('phone') is-invalid @enderror"
                                           value="{{ old('phone') }}">
                                    @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                                    <input type="password" name="password" id="password"
                                           class="form-control @error('password') is-invalid @enderror"
                                           required autocomplete="new-password">
                                    @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="password_confirmation" class="form-label">Confirm Password <span class="text-danger">*</span></label>
                                    <input type="password" name="password_confirmation" id="password_confirmation"
                                           class="form-control" required autocomplete="new-password">
                                </div>
                            </div>
                        </div>

                        <hr class="my-4">

                        {{-- Radiologist Profile --}}
                        <h6 class="text-muted text-uppercase fw-semibold mb-3" style="font-size:.75rem;letter-spacing:.05em;">Radiologist Profile</h6>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="license_number" class="form-label">License Number</label>
                                    <input type="text" name="license_number" id="license_number"
                                           class="form-control @error('license_number') is-invalid @enderror"
                                           value="{{ old('license_number') }}">
                                    @error('license_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="specialization" class="form-label">Specialization</label>
                                    <input type="text" name="specialization" id="specialization"
                                           class="form-control @error('specialization') is-invalid @enderror"
                                           value="{{ old('specialization') }}"
                                           placeholder="e.g., Diagnostic Radiology, Interventional Radiology">
                                    @error('specialization')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>
                        </div>

                        <hr class="my-4">

                        {{-- Modality Rates --}}
                        <h6 class="text-muted text-uppercase fw-semibold mb-1" style="font-size:.75rem;letter-spacing:.05em;">Modality Rates</h6>
                        <p class="text-muted small mb-3">Set the rate per report for each imaging modality. These are used to calculate radiologist earnings.</p>
                        <div class="mb-3">
                            <label for="rate_per_report" class="form-label">Default Rate per Report (₦)</label>
                            <input type="number" step="0.01" min="0"
                                name="rate_per_report"
                                id="rate_per_report"
                                class="form-control @error('rate_per_report') is-invalid @enderror"
                                placeholder="0.00"
                                value="{{ old('rate_per_report') }}">
                            <div class="form-text">Applies to any modality left blank below. Studies can only be reported once a usable rate resolves, so set this or price each modality.</div>
                            @error('rate_per_report')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        @if($categories->count())
                        <div class="table-responsive">
                            <table class="table table-bordered table-sm">
                                <thead class="table-light">
                                    <tr>
                                        <th>Modality</th>
                                        <th style="width:240px;">Rate per Report (₦)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($categories as $category)
                                    <tr>
                                        <td class="align-middle">{{ $category->name }}</td>
                                        <td>
                                            <input type="number" step="0.01" min="0"
                                                name="category_rates[{{ $category->id }}]"
                                                class="form-control form-control-sm @error('category_rates.' . $category->id) is-invalid @enderror"
                                                placeholder="0.00"
                                                value="{{ old('category_rates.' . $category->id) }}">
                                            @error('category_rates.' . $category->id)
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @else
                        <div class="alert alert-warning">No modalities configured yet. Please add radiology categories first.</div>
                        @endif

                        <div class="d-flex justify-content-end gap-2 mt-4">
                            <a href="{{ route('app.radiologists.index') }}" class="btn btn-secondary">Cancel</a>
                            <button type="submit" class="btn btn-primary">
                                <i class="ti tabler-check me-1"></i> Create Radiologist
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
