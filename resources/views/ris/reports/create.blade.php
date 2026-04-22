@extends('layouts.app')

@section('content')
<div class="container-xl">
    <div class="page-header d-print-none">
        <div class="row align-items-center">
            <div class="col">
                <h2 class="page-title">
                    Submit Findings for {{ $risOrder->order_ref }}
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
                    <div class="card-header">
                        <h3 class="card-title">Order Information</h3>
                    </div>
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <strong>Subject:</strong> {{ $risOrder->subject_name }}
                            </div>
                            <div class="col-md-6">
                                <strong>Modality:</strong> {{ $risOrder->category?->name ?? $risOrder->test?->category?->name ?? '—' }}
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <strong>Study:</strong> {{ $risOrder->test?->name ?? '—' }}
                            </div>
                            <div class="col-md-6">
                                <strong>Assigned Radiologist:</strong> {{ $risOrder->radiologistProfile->user->firstname }} {{ $risOrder->radiologistProfile->user->lastname }}
                            </div>
                        </div>
                        @if($risOrder->clinical_indication)
                            <div class="row mb-3">
                                <div class="col-12">
                                    <strong>Clinical Indication:</strong>
                                    <p>{{ $risOrder->clinical_indication }}</p>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="card mt-3">
                    <div class="card-header">
                        <h3 class="card-title">Findings</h3>
                    </div>
                    <div class="card-body">
                        <form action="{{ route('app.ris.reports.store', $risOrder) }}" method="POST">
                            @csrf

                            <div class="mb-3">
                                <label class="form-label" for="findings">Findings <span class="text-danger">*</span></label>
                                <textarea class="form-control @error('findings') is-invalid @enderror" 
                                          id="findings" name="findings" rows="10" required>{{ old('findings') }}</textarea>
                                @error('findings')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                                <small class="form-hint">Enter the radiologist's findings and observations.</small>
                            </div>

                            <div class="form-footer">
                                <a href="{{ route('app.ris.orders.show', $risOrder) }}" class="btn btn-link">Cancel</a>
                                <button type="submit" class="btn btn-primary">Submit Findings</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
