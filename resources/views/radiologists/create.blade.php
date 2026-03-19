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
                    <h4 class="mb-0">Add New Radiologist</h4>
                </div>
                <div class="card-body">
                    <form action="{{ route('app.radiologists.store') }}" method="POST">
                        @csrf

                        <div class="mb-3">
                            <label for="user_id" class="form-label">Select User <span class="text-danger">*</span></label>
                            <select name="user_id" id="user_id" class="form-select @error('user_id') is-invalid @enderror" required>
                                <option value="">-- Select User --</option>
                                @foreach($users as $user)
                                    <option value="{{ $user->id }}" {{ old('user_id') == $user->id ? 'selected' : '' }}>
                                        {{ $user->firstname }} {{ $user->lastname }} ({{ $user->email }})
                                    </option>
                                @endforeach
                            </select>
                            @error('user_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <small class="form-text text-muted">Only users without radiologist profiles are shown</small>
                        </div>

                        <div class="mb-3">
                            <label for="rate_per_report" class="form-label">Rate per Report (₦) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="rate_per_report" id="rate_per_report" 
                                   class="form-control @error('rate_per_report') is-invalid @enderror" 
                                   value="{{ old('rate_per_report') }}" required>
                            @error('rate_per_report')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="license_number" class="form-label">License Number</label>
                            <input type="text" name="license_number" id="license_number" 
                                   class="form-control @error('license_number') is-invalid @enderror" 
                                   value="{{ old('license_number') }}">
                            @error('license_number')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="specialization" class="form-label">Specialization</label>
                            <input type="text" name="specialization" id="specialization" 
                                   class="form-control @error('specialization') is-invalid @enderror" 
                                   value="{{ old('specialization') }}" 
                                   placeholder="e.g., Diagnostic Radiology, Interventional Radiology">
                            @error('specialization')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Category-Specific Rates -->
                        @if($categories->count())
                        <div class="mb-3">
                            <label class="form-label">Category-Specific Rates (Optional)</label>
                            <p class="text-muted small mb-2">Override the default rate for specific imaging modalities. Leave blank to use the default rate.</p>
                            <div class="table-responsive">
                                <table class="table table-bordered table-sm">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Category</th>
                                            <th style="width: 200px;">Rate per Report (₦)</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($categories as $category)
                                        <tr>
                                            <td>{{ $category->name }}</td>
                                            <td>
                                                <input type="number" step="0.01" min="0"
                                                    name="category_rates[{{ $category->id }}]"
                                                    class="form-control form-control-sm"
                                                    placeholder="Use default"
                                                    value="{{ old('category_rates.' . $category->id) }}">
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        @endif

                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('app.radiologists.index') }}" class="btn btn-secondary">Cancel</a>
                            <button type="submit" class="btn btn-primary">
                                <i class="ti tabler-check"></i> Add Radiologist
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
