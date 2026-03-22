@if($errors->any())
<div class="alert alert-danger mb-4">
    <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
</div>
@endif

<div class="row g-3 mb-4">
    <div class="col-md-6">
        <label class="form-label">Name <span class="text-danger">*</span></label>
        <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
            value="{{ old('name', $branch->name ?? '') }}" required>
        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Code <span class="text-danger">*</span></label>
        <input type="text" name="code" class="form-control @error('code') is-invalid @enderror"
            value="{{ old('code', $branch->code ?? '') }}"
            {{ isset($branch) ? 'readonly' : '' }} required>
        @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
        @isset($branch)<small class="text-muted">Code cannot be changed after creation.</small>@endisset
    </div>
    <div class="col-md-6">
        <label class="form-label">Hospital Number Prefix</label>
        <input type="text" name="hospital_number_prefix" class="form-control @error('hospital_number_prefix') is-invalid @enderror"
            value="{{ old('hospital_number_prefix', $branch->hospital_number_prefix ?? '') }}">
        @error('hospital_number_prefix')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Phone</label>
        <input type="text" name="phone" class="form-control" value="{{ old('phone', $branch->phone ?? '') }}">
    </div>
    <div class="col-md-6">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-control" value="{{ old('email', $branch->email ?? '') }}">
    </div>
    <div class="col-md-12">
        <label class="form-label">Address</label>
        <textarea name="address" class="form-control" rows="2">{{ old('address', $branch->address ?? '') }}</textarea>
    </div>
    <div class="col-md-12">
        <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1"
                {{ old('is_active', $branch->is_active ?? true) ? 'checked' : '' }}>
            <label class="form-check-label" for="is_active">Active</label>
        </div>
    </div>
</div>
