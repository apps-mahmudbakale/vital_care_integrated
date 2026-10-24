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
                    <h4 class="mb-0">Edit Radiologist</h4>
                </div>
                <div class="card-body">
                    <form action="{{ route('app.radiologists.update', $radiologist) }}" method="POST">
                        @csrf
                        @method('PUT')

                        {{-- User (read-only) --}}
                        <h6 class="text-muted text-uppercase fw-semibold mb-3" style="font-size:.75rem;letter-spacing:.05em;">User Account</h6>
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <label class="form-label">Name</label>
                                <input type="text" class="form-control"
                                       value="{{ $radiologist->user->firstname }} {{ $radiologist->user->lastname }}" disabled>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email</label>
                                <input type="text" class="form-control" value="{{ $radiologist->user->email }}" disabled>
                            </div>
                        </div>

                        <hr class="my-4">

                        {{-- Profile --}}
                        <h6 class="text-muted text-uppercase fw-semibold mb-3" style="font-size:.75rem;letter-spacing:.05em;">Radiologist Profile</h6>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="license_number" class="form-label">License Number</label>
                                    <input type="text" name="license_number" id="license_number"
                                           class="form-control @error('license_number') is-invalid @enderror"
                                           value="{{ old('license_number', $radiologist->license_number) }}">
                                    @error('license_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="specialization" class="form-label">Specialization</label>
                                    <input type="text" name="specialization" id="specialization"
                                           class="form-control @error('specialization') is-invalid @enderror"
                                           value="{{ old('specialization', $radiologist->specialization) }}"
                                           placeholder="e.g., Diagnostic Radiology, Interventional Radiology">
                                    @error('specialization')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>
                        </div>

                        <div class="mb-4">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_active" id="is_active"
                                       value="1" {{ old('is_active', $radiologist->is_active) ? 'checked' : '' }}>
                                <label class="form-check-label" for="is_active">Active</label>
                            </div>
                            <small class="text-muted">Inactive radiologists cannot be assigned to new reports</small>
                        </div>

                        <hr class="my-4">

                        {{-- Modality Rates --}}
                        <h6 class="text-muted text-uppercase fw-semibold mb-1" style="font-size:.75rem;letter-spacing:.05em;">Modality Rates</h6>
                        <p class="text-muted small mb-3">Rate per report for each imaging modality. Used to calculate radiologist earnings.</p>
                        <div class="mb-3">
                            <label for="rate_per_report" class="form-label">Default Rate per Report (₦)</label>
                            <input type="number" step="0.01" min="0"
                                name="rate_per_report"
                                id="rate_per_report"
                                class="form-control @error('rate_per_report') is-invalid @enderror"
                                placeholder="0.00"
                                value="{{ old('rate_per_report', $radiologist->rate_per_report) }}">
                            <div class="form-text">Applies to any modality left blank below. Studies can only be reported once a usable rate resolves, so set this or price each modality.</div>
                            @error('rate_per_report')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered">
                                <thead class="table-light">
                                    <tr>
                                        <th>Modality</th>
                                        <th style="width:240px;">Rate per Report (₦)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($categories as $category)
                                    @php
                                        $existingRate = $radiologist->categoryRates
                                            ->where('radiology_category_id', $category->id)
                                            ->first();
                                    @endphp
                                    <tr>
                                        <td class="align-middle">{{ $category->name }}</td>
                                        <td>
                                            <input type="number" step="0.01" min="0"
                                                name="category_rates[{{ $category->id }}]"
                                                class="form-control form-control-sm @error('category_rates.' . $category->id) is-invalid @enderror"
                                                placeholder="0.00"
                                                value="{{ old('category_rates.' . $category->id, $existingRate?->rate_per_report) }}">
                                            @error('category_rates.' . $category->id)
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="d-flex justify-content-end gap-2 mt-4">
                            <a href="{{ route('app.radiologists.index') }}" class="btn btn-secondary">Cancel</a>
                            <button type="submit" class="btn btn-primary">
                                <i class="ti tabler-check me-1"></i> Update Radiologist
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
