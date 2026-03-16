@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="mb-4">
        <a href="{{ route('app.radiologists.index') }}" class="btn btn-sm btn-secondary">
            <i class="ti tabler-arrow-left"></i> Back to Radiologists
        </a>
    </div>

    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h4 class="mb-0">Edit Radiologist</h4>
                </div>
                <div class="card-body">
                    <form action="{{ route('app.radiologists.update', $radiologist) }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label class="form-label">User</label>
                            <input type="text" class="form-control" 
                                   value="{{ $radiologist->user->firstname }} {{ $radiologist->user->lastname }}" 
                                   disabled>
                            <small class="form-text text-muted">User cannot be changed</small>
                        </div>

                        <div class="mb-3">
                            <label for="rate_per_report" class="form-label">Default Rate per Report (₦) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="rate_per_report" id="rate_per_report" 
                                   class="form-control @error('rate_per_report') is-invalid @enderror" 
                                   value="{{ old('rate_per_report', $radiologist->rate_per_report) }}" required>
                            <small class="form-text text-muted">Used when no category-specific rate is set</small>
                            @error('rate_per_report')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-4">
                            <label class="form-label">Category-Specific Rates (₦)</label>
                            <small class="form-text text-muted d-block mb-3">Set different rates for specific imaging modalities. Leave blank to use default rate.</small>
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Imaging Category</th>
                                            <th>Rate per Report</th>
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
                                                <td>{{ $category->name }}</td>
                                                <td>
                                                    <input type="number" step="0.01" 
                                                           name="category_rates[{{ $category->id }}]" 
                                                           class="form-control form-control-sm @error('category_rates.' . $category->id) is-invalid @enderror" 
                                                           value="{{ old('category_rates.' . $category->id, $existingRate?->rate_per_report) }}"
                                                           placeholder="Leave blank for default">
                                                    @error('category_rates.' . $category->id)
                                                        <div class="invalid-feedback">{{ $message }}</div>
                                                    @enderror
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="license_number" class="form-label">License Number</label>
                            <input type="text" name="license_number" id="license_number" 
                                   class="form-control @error('license_number') is-invalid @enderror" 
                                   value="{{ old('license_number', $radiologist->license_number) }}">
                            @error('license_number')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="specialization" class="form-label">Specialization</label>
                            <input type="text" name="specialization" id="specialization" 
                                   class="form-control @error('specialization') is-invalid @enderror" 
                                   value="{{ old('specialization', $radiologist->specialization) }}" 
                                   placeholder="e.g., Diagnostic Radiology, Interventional Radiology">
                            @error('specialization')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_active" id="is_active" 
                                       value="1" {{ old('is_active', $radiologist->is_active) ? 'checked' : '' }}>
                                <label class="form-check-label" for="is_active">
                                    Active Status
                                </label>
                            </div>
                            <small class="form-text text-muted">Inactive radiologists cannot be assigned to new reports</small>
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('app.radiologists.index') }}" class="btn btn-secondary">Cancel</a>
                            <button type="submit" class="btn btn-primary">
                                <i class="ti tabler-check"></i> Update Radiologist
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
