<div class="position-relative" wire:loading.class="opacity-50" style="transition:opacity .15s ease">
    <div wire:loading class="position-absolute top-50 start-50 translate-middle" style="z-index:20">
        <div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading…</span></div>
    </div>
    {{-- Stats --}}
    <div class="row g-4 mb-4">
        <div class="col-6 col-md-3">
            <div class="card shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="avatar">
                        <span class="avatar-initial rounded bg-label-primary">
                            <i class="ti tabler-users ti-md"></i>
                        </span>
                    </div>
                    <div>
                        <div class="fs-4 fw-bold">{{ \App\Models\Patient::withoutGlobalScope(\App\Models\Scopes\BranchScope::class)->count() }}</div>
                        <div class="text-muted small">Total Patients</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="avatar">
                        <span class="avatar-initial rounded bg-label-success">
                            <i class="ti tabler-user-plus ti-md"></i>
                        </span>
                    </div>
                    <div>
                        <div class="fs-4 fw-bold">{{ \App\Models\Patient::withoutGlobalScope(\App\Models\Scopes\BranchScope::class)->whereDate('created_at', today())->count() }}</div>
                        <div class="text-muted small">New Today</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">

            {{-- Toolbar --}}
            <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-4">
                <div class="d-flex gap-2 flex-wrap align-items-center">
                    <div class="input-group" style="width:260px;">
                        <span class="input-group-text"><i class="ti tabler-search"></i></span>
                        <input wire:model.live.debounce.300ms="search"
                               type="text" class="form-control"
                               placeholder="Name, hospital no, phone…">
                    </div>
                    @if($isSuperAdmin && $branches->isNotEmpty())
                    <select wire:model.live="filterBranchId" class="form-select" style="width:180px;">
                        <option value="">All Branches</option>
                        @foreach($branches as $branch)
                        <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                        @endforeach
                    </select>
                    @endif
                </div>

                <div class="d-flex align-items-center gap-2">
                    {{-- View toggle --}}
                    <div class="btn-group" role="group">
                        <button type="button"
                            wire:click="toggleView('table')"
                            class="btn btn-sm {{ $viewMode === 'table' ? 'btn-primary' : 'btn-outline-secondary' }}"
                            title="Table view">
                            <i class="ti tabler-list"></i>
                        </button>
                        <button type="button"
                            wire:click="toggleView('card')"
                            class="btn btn-sm {{ $viewMode === 'card' ? 'btn-primary' : 'btn-outline-secondary' }}"
                            title="Card view">
                            <i class="ti tabler-layout-grid"></i>
                        </button>
                    </div>
                    <a href="{{ route('app.patients.create') }}" class="btn btn-primary btn-sm">
                        <i class="ti tabler-plus me-1"></i> Add Patient
                    </a>
                </div>
            </div>

            {{-- TABLE VIEW --}}
            @if($viewMode === 'table')
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="white-space:nowrap;">
                    <thead class="table-light">
                        <tr>
                            <th>Patient</th>
                            <th>Hospital No.</th>
                            <th>Phone</th>
                            <th>Gender</th>
                            <th>Age</th>
                            <th>Payment</th>
                            <th>Registered</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($patients as $patient)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="avatar avatar-sm flex-shrink-0">
                                        <span class="avatar-initial rounded-circle bg-label-primary">
                                            {{ strtoupper(substr($patient->user->firstname ?? 'P', 0, 1)) }}{{ strtoupper(substr($patient->user->lastname ?? '', 0, 1)) }}
                                        </span>
                                    </div>
                                    <div>
                                        <span class="fw-medium">{{ $patient->user->firstname ?? '' }} {{ $patient->user->lastname ?? '' }}</span>
                                        @if($patient->user->email ?? false)
                                        <div class="text-muted small">{{ $patient->user->email }}</div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td><span class="badge bg-label-secondary">{{ $patient->hospital_no }}</span></td>
                            <td class="text-muted">{{ $patient->phone ?? '—' }}</td>
                            <td>
                                @if($patient->gender)
                                <span class="badge bg-label-info">{{ $patient->gender }}</span>
                                @else
                                <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="text-muted">{{ $patient->getAge() ?? '—' }}</td>
                            <td>
                                @if($patient->hmo_id)
                                <span class="badge bg-label-warning">Insurance</span>
                                @else
                                <span class="badge bg-label-secondary">Self Pay</span>
                                @endif
                            </td>
                            <td class="text-muted small">{{ $patient->created_at->format('d M Y') }}</td>
                            <td>
                                <a href="{{ route('app.patients.show', $patient->id) }}"
                                   class="btn btn-sm btn-icon btn-label-primary" title="View Folder">
                                    <i class="ti tabler-folder-open"></i>
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="ti tabler-users-off fs-2 d-block mb-2"></i>
                                No patients found.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- CARD VIEW --}}
            @else
            <div class="row g-3">
                @forelse($patients as $patient)
                <div class="col-xl-3 col-lg-4 col-md-6">
                    <div class="card border h-100 shadow-none" style="border-radius:12px;">
                        <div class="card-body p-3">
                            {{-- Header row --}}
                            <div class="d-flex align-items-center gap-3 mb-3">
                                <div class="avatar avatar-md flex-shrink-0">
                                    <span class="avatar-initial rounded-circle bg-label-primary fs-5">
                                        {{ strtoupper(substr($patient->user->firstname ?? 'P', 0, 1)) }}{{ strtoupper(substr($patient->user->lastname ?? '', 0, 1)) }}
                                    </span>
                                </div>
                                <div class="overflow-hidden">
                                    <div class="fw-semibold text-truncate">{{ $patient->user->firstname ?? '' }} {{ $patient->user->lastname ?? '' }}</div>
                                    <div class="text-muted small">{{ $patient->hospital_no }}</div>
                                </div>
                            </div>

                            {{-- Details --}}
                            <div class="d-flex flex-wrap gap-1 mb-3">
                                @if($patient->gender)
                                <span class="badge bg-label-info">{{ $patient->gender }}</span>
                                @endif
                                @if($patient->getAge())
                                <span class="badge bg-label-secondary">{{ $patient->getAge() }}</span>
                                @endif
                                @if($patient->hmo_id)
                                <span class="badge bg-label-warning">Insurance</span>
                                @else
                                <span class="badge bg-label-secondary">Self Pay</span>
                                @endif
                            </div>

                            @if($patient->phone)
                            <div class="text-muted small mb-3">
                                <i class="ti tabler-phone me-1"></i>{{ $patient->phone }}
                            </div>
                            @endif

                            <a href="{{ route('app.patients.show', $patient->id) }}"
                               class="btn btn-sm btn-primary w-100">
                                <i class="ti tabler-folder-open me-1"></i> View Folder
                            </a>
                        </div>
                    </div>
                </div>
                @empty
                <div class="col-12 text-center py-5 text-muted">
                    <i class="ti tabler-users-off fs-2 d-block mb-2"></i>
                    No patients found.
                </div>
                @endforelse
            </div>
            @endif

            @if($patients->hasPages())
            <div class="mt-4">
                {{ $patients->links() }}
            </div>
            @endif

        </div>
    </div>
</div>
