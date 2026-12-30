<div class="card-body">
    {{-- Filters --}}
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <label class="form-label" for="beds-patient-filter">Filter By Patient</label>
            <select id="beds-patient-filter" wire:model.live="patient_id" class="form-select">
                <option value="">All Patients</option>
                @foreach($bedPatients as $patient)
                    <option value="{{ $patient->id }}">
                        {{ $patient->user?->FullName() ?? 'Unknown patient' }} — {{ $patient->hospital_no }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="beds-ward-filter">Filter By Ward</label>
            <select id="beds-ward-filter" wire:model.live="ward_id" class="form-select">
                <option value="">All Wards</option>
                @foreach($wards as $ward)
                    <option value="{{ $ward->id }}">{{ $ward->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4 d-flex align-items-end">
            <div class="form-check form-switch mb-2">
                <input class="form-check-input" type="checkbox" id="beds-available-only" wire:model.live="availableOnly">
                <label class="form-check-label" for="beds-available-only">Available only</label>
            </div>
        </div>
    </div>

    @php
        $totalBeds = $wardRows->sum(fn ($ward) => $ward->beds->count());
        $occupied = $wardRows->sum(fn ($ward) => $ward->beds->filter(fn ($b) => $b->admissions->isNotEmpty())->count());
    @endphp

    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div class="d-flex gap-3 small">
            <span><span class="badge bg-label-success">&nbsp;</span> {{ $totalBeds - $occupied }} free</span>
            <span><span class="badge bg-label-danger">&nbsp;</span> {{ $occupied }} occupied</span>
        </div>
    </div>

    <div class="row g-4">
        @forelse($wardRows as $ward)
            @php
                $beds = $availableOnly
                    ? $ward->beds->filter(fn ($b) => $b->admissions->isEmpty())->values()
                    : $ward->beds;
            @endphp
            @if($beds->isNotEmpty())
                <div class="col-12">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h6 class="mb-0">
                                <i class="ti tabler-building-hospital me-1"></i> {{ $ward->name }}
                                <small class="text-muted ms-2">{{ $ward->beds->filter(fn ($b) => $b->admissions->isNotEmpty())->count() }}/{{ $ward->beds->count() }} beds in use</small>
                            </h6>
                            @if($ward->location)
                                <small class="text-muted">{{ $ward->location }}</small>
                            @endif
                        </div>
                        <div class="card-body">
                            @if($beds->isEmpty())
                                <p class="text-muted mb-0">No beds match the current filter.</p>
                            @else
                                <div class="row g-3">
                                    @foreach($beds as $bed)
                                        @php($stay = $bed->admissions->first())
                                        <div class="col-6 col-md-4 col-xl-3">
                                            <div class="border rounded p-3 h-100 {{ $stay ? 'border-danger-subtle bg-label-danger' : 'border-success-subtle' }}">
                                                <div class="d-flex justify-content-between align-items-start mb-2">
                                                    <span class="fw-semibold">{{ $bed->name }}</span>
                                                    @if($stay)
                                                        <span class="badge bg-danger">Occupied</span>
                                                    @else
                                                        <span class="badge bg-success">Free</span>
                                                    @endif
                                                </div>
                                                @if($stay)
                                                    <div class="small text-truncate" title="{{ $stay->patient?->user?->FullName() }}">
                                                        {{ $stay->patient?->user?->FullName() ?? 'Unknown' }}
                                                    </div>
                                                    <div class="small text-muted mb-2">
                                                        Since {{ $stay->admitted_at?->format('d M Y') }}
                                                        · {{ $stay->admission_no }}
                                                    </div>
                                                    <a href="{{ route('app.admissions.show', $stay->id) }}" class="btn btn-sm btn-label-danger w-100">
                                                        Open case
                                                    </a>
                                                @else
                                                    <div class="small text-muted mb-2">₦{{ number_format((float) $bed->price, 2) }} / day</div>
                                                    <a href="{{ route('app.admissions.index') }}" class="btn btn-sm btn-label-success w-100">
                                                        View requests
                                                    </a>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            @endif
        @empty
            <div class="col-12">
                <div class="card"><div class="card-body text-center text-muted py-5">No wards have been set up yet.</div></div>
            </div>
        @endforelse
    </div>

    @if($wardRows->isNotEmpty() && $wardRows->every(fn ($w) => ($availableOnly ? $w->beds->filter(fn ($b) => $b->admissions->isEmpty()) : $w->beds)->isEmpty()))
        <div class="card mt-3">
            <div class="card-body text-center text-muted py-4">No beds match the current filters.</div>
        </div>
    @endif
</div>
