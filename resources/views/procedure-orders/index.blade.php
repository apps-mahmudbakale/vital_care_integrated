@extends('layouts.app')

@section('title', 'Procedures')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="row g-6 mb-6">
        <div class="col-sm-6 col-xl-3">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-start justify-content-between">
                        <div class="content-left">
                            <span class="text-heading">Total Procedures</span>
                            <div class="d-flex align-items-center my-1">
                                <h4 class="mb-0 me-2">{{ App\Models\ProcedureOrder::count() }}</h4>
                            </div>
                            <small class="mb-0 text-body">Historical</small>
                        </div>
                        <span class="badge bg-label-primary rounded p-2">
                            <i class="icon-base ti tabler-activity icon-lg"></i>
                        </span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-start justify-content-between">
                        <div class="content-left">
                            <span class="text-heading">Active Procedures</span>
                            <div class="d-flex align-items-center my-1">
                                <h4 class="mb-0 me-2">{{ App\Models\ProcedureOrder::where('status', 'in_progress')->count() }}</h4>
                            </div>
                            <small class="mb-0 text-body">In Progress</small>
                        </div>
                        <span class="badge bg-label-warning rounded p-2">
                            <i class="icon-base ti tabler-activity icon-lg"></i>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Procedure Orders List -->
    <livewire:procedure-orders />
</div>

<!-- New Procedure Request Modal -->
<div class="modal fade" id="newProcedureModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="ti tabler-plus me-2"></i> New Procedure Request</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('app.procedure-orders.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <!-- Patient Search -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Select Patient <span class="text-danger">*</span></label>
                        <select name="patient_id" id="procedure-patient-select" class="form-select" required style="width:100%">
                            <option value=""></option>
                            @foreach(\App\Models\Patient::with('user')->get() as $patient)
                                <option value="{{ $patient->id }}">{{ $patient->user->FullName() }} ({{ $patient->hospital_no }})</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Procedure -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Procedure <span class="text-danger">*</span></label>
                        <select name="procedure_id" class="form-select" required>
                            <option value="">-- Select Procedure --</option>
                            @foreach(\App\Models\Procedure::orderBy('name')->get() as $procedure)
                                <option value="{{ $procedure->id }}">{{ $procedure->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Notes -->
                    <div class="mb-3">
                        <label class="form-label">Notes <span class="text-muted">(optional)</span></label>
                        <textarea name="notes" class="form-control" rows="3" placeholder="Any special instructions or notes..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="ti tabler-device-floppy me-1"></i> Create Procedure Order
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.getElementById('newProcedureModal').addEventListener('shown.bs.modal', function() {
        if (typeof jQuery !== 'undefined' && !$('#procedure-patient-select').hasClass('select2-hidden-accessible')) {
            $('#procedure-patient-select').select2({
                placeholder: 'Search by name or hospital number...',
                allowClear: true,
                width: '100%',
                dropdownParent: $('#newProcedureModal')
            });
        }
    });
</script>
@endpush

@endsection
