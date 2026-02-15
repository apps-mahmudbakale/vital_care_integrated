@extends('layouts.app')

@section('title', 'Drug Request Details')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header border-bottom d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Drug Request Details</h5>
                    <a href="{{ route('app.patients.show', $drugRequest->patient_id) }}" class="btn btn-label-secondary btn-sm">
                        <i class="ti tabler-arrow-left me-1"></i> Back to Patient
                    </a>
                </div>
                <div class="card-body p-5">
                    <div class="row g-4">
                        <div class="col-sm-6">
                            <label class="text-muted small text-uppercase fw-medium">Patient</label>
                            <p class="fw-bold fs-5 mb-1 text-primary">{{ $drugRequest->patient->user->FullName() }}</p>
                            <small class="text-muted">Hosp. No: {{ $drugRequest->patient->hospital_no }}</small>
                        </div>
                        <div class="col-sm-6 text-sm-end">
                            <label class="text-muted small text-uppercase fw-medium">Status</label>
                            <div class="mb-1">
                                <span class="badge bg-label-{{ $drugRequest->status == 'dispensed' ? 'success' : ($drugRequest->status == 'cancelled' ? 'danger' : 'warning') }}">
                                    {{ ucfirst($drugRequest->status) }}
                                </span>
                            </div>
                            <small class="text-muted">{{ $drugRequest->created_at->format('d M Y, H:i') }}</small>
                        </div>
                        
                        <div class="col-12">
                            <hr class="my-0">
                        </div>
                        
                        <div class="col-sm-6">
                            <label class="text-muted small text-uppercase fw-medium">Drug</label>
                            <p class="fw-bold mb-0 text-dark fs-6">
                                @if($drugRequest->generic)
                                    {{ $drugRequest->generic->name }}
                                @elseif($drugRequest->drug)
                                    {{ $drugRequest->drug->name }}
                                @else
                                    N/A
                                @endif
                            </p>
                            @if($drugRequest->drug && $drugRequest->generic)
                                <small class="text-muted">Brand: {{ $drugRequest->drug->name }}</small>
                            @endif
                        </div>
                        <div class="col-sm-6 text-sm-end">
                            <label class="text-muted small text-uppercase fw-medium">Quantity</label>
                            <p class="fw-bold mb-0 text-dark fs-6">{{ $drugRequest->quantity }}</p>
                        </div>

                        <div class="col-sm-4">
                            <label class="text-muted small text-uppercase fw-medium">Dosage</label>
                            <p class="mb-0">{{ $drugRequest->dosage ?: 'Not specified' }}</p>
                        </div>
                        <div class="col-sm-4">
                            <label class="text-muted small text-uppercase fw-medium">Frequency</label>
                            <p class="mb-0">{{ $drugRequest->frequency ?: 'Not specified' }}</p>
                        </div>
                        <div class="col-sm-4">
                            <label class="text-muted small text-uppercase fw-medium">Duration</label>
                            <p class="mb-0">
                                @if($drugRequest->duration)
                                    {{ $drugRequest->duration }} {{ $drugRequest->duration_unit }}
                                @else
                                    Not specified
                                @endif
                            </p>
                        </div>

                        @if($drugRequest->store)
                        <div class="col-12">
                            <div class="card bg-label-info border-0">
                                <div class="card-body p-3">
                                    <label class="text-muted small text-uppercase fw-medium d-block mb-2">Pharmacy Store</label>
                                    <p class="mb-0">{{ $drugRequest->store->name }} @if($drugRequest->store->location)({{ $drugRequest->store->location }})@endif</p>
                                </div>
                            </div>
                        </div>
                        @endif

                        @if($drugRequest->notes)
                        <div class="col-12">
                            <div class="card bg-label-secondary border-0">
                                <div class="card-body p-3">
                                    <label class="text-muted small text-uppercase fw-medium d-block mb-2">Special Instructions</label>
                                    <p class="mb-0">{{ $drugRequest->notes }}</p>
                                </div>
                            </div>
                        </div>
                        @endif

                        <div class="col-12">
                            <div class="card bg-label-primary border-0">
                                <div class="card-body p-3">
                                    <label class="text-muted small text-uppercase fw-medium d-block mb-2">Requested By</label>
                                    <p class="mb-0">{{ $drugRequest->user->firstname }} {{ $drugRequest->user->lastname }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-footer border-top p-4 text-end">
                    @if($drugRequest->status !== 'dispensed')
                    <a href="{{ route('app.drug-requests.edit', $drugRequest->id) }}" class="btn btn-primary">Update Request</a>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
