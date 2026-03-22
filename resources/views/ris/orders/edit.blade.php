@extends('layouts.app')

@section('content')
<div class="container-xl">
    <div class="page-header d-print-none">
        <div class="row align-items-center">
            <div class="col">
                <h2 class="page-title">
                    Edit RIS Order {{ $risOrder->order_ref }}
                </h2>
            </div>
        </div>
    </div>
</div>

<div class="page-wrapper">
    <div class="container-xl">
        <div class="row">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-body">
                        <form action="{{ route('app.ris.orders.update', $risOrder) }}" method="POST">
                            @csrf
                            @method('PUT')

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label" for="subject_name">Subject Name <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control @error('subject_name') is-invalid @enderror" 
                                               id="subject_name" name="subject_name" value="{{ old('subject_name', $risOrder->subject_name) }}" required>
                                        @error('subject_name')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label" for="subject_dob">Date of Birth</label>
                                        <input type="date" class="form-control @error('subject_dob') is-invalid @enderror" 
                                               id="subject_dob" name="subject_dob" value="{{ old('subject_dob', $risOrder->subject_dob?->format('Y-m-d')) }}">
                                        @error('subject_dob')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label" for="subject_sex">Sex</label>
                                        <select class="form-control @error('subject_sex') is-invalid @enderror" 
                                                id="subject_sex" name="subject_sex">
                                            <option value="">-- Select --</option>
                                            <option value="M" @selected(old('subject_sex', $risOrder->subject_sex) === 'M')>Male</option>
                                            <option value="F" @selected(old('subject_sex', $risOrder->subject_sex) === 'F')>Female</option>
                                            <option value="Other" @selected(old('subject_sex', $risOrder->subject_sex) === 'Other')>Other</option>
                                        </select>
                                        @error('subject_sex')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label" for="subject_phone">Phone Number</label>
                                        <input type="tel" class="form-control @error('subject_phone') is-invalid @enderror" 
                                               id="subject_phone" name="subject_phone" value="{{ old('subject_phone', $risOrder->subject_phone) }}">
                                        @error('subject_phone')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label" for="radiology_test_id">Radiology Test <span class="text-danger">*</span></label>
                                        <select class="form-control @error('radiology_test_id') is-invalid @enderror" 
                                                id="radiology_test_id" name="radiology_test_id" required>
                                            <option value="">-- Select Test --</option>
                                            @foreach($categories as $category)
                                                <optgroup label="{{ $category->name }}">
                                                    @foreach($category->tests as $test)
                                                        <option value="{{ $test->id }}" @selected(old('radiology_test_id', $risOrder->radiology_test_id) == $test->id)>
                                                            {{ $test->name }}
                                                        </option>
                                                    @endforeach
                                                </optgroup>
                                            @endforeach
                                        </select>
                                        @error('radiology_test_id')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label" for="priority">Priority <span class="text-danger">*</span></label>
                                        <select class="form-control @error('priority') is-invalid @enderror" 
                                                id="priority" name="priority" required>
                                            <option value="">-- Select Priority --</option>
                                            <option value="Routine" @selected(old('priority', $risOrder->priority) === 'Routine')>Routine</option>
                                            <option value="Urgent" @selected(old('priority', $risOrder->priority) === 'Urgent')>Urgent</option>
                                            <option value="STAT" @selected(old('priority', $risOrder->priority) === 'STAT')>STAT</option>
                                        </select>
                                        @error('priority')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label" for="referring_clinician">Referring Clinician</label>
                                <input type="text" class="form-control @error('referring_clinician') is-invalid @enderror" 
                                       id="referring_clinician" name="referring_clinician" value="{{ old('referring_clinician', $risOrder->referring_clinician) }}">
                                @error('referring_clinician')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label class="form-label" for="referring_facility">Referring Facility</label>
                                <input type="text" class="form-control @error('referring_facility') is-invalid @enderror" 
                                       id="referring_facility" name="referring_facility" value="{{ old('referring_facility', $risOrder->referring_facility) }}">
                                @error('referring_facility')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label class="form-label" for="clinical_indication">Clinical Indication</label>
                                <textarea class="form-control @error('clinical_indication') is-invalid @enderror" 
                                          id="clinical_indication" name="clinical_indication" rows="4">{{ old('clinical_indication', $risOrder->clinical_indication) }}</textarea>
                                @error('clinical_indication')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="form-footer">
                                <a href="{{ route('app.ris.orders.show', $risOrder) }}" class="btn btn-link">Cancel</a>
                                <button type="submit" class="btn btn-primary">Update Order</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
