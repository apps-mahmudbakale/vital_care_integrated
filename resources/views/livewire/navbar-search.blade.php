<div class="navbar-search-wrapper position-relative flex-grow-1 mx-md-4" style="width: 100%; max-width: 800px;">

    <div class="input-group input-group-merge shadow-none border-0 bg-label-secondary rounded-pill">
        <span class="input-group-text bg-transparent border-0">
            <i class="ti tabler-search text-muted"></i>
        </span>
        <input type="text"
               class="form-control bg-transparent border-0 ps-0"
               wire:model.live.debounce.300ms="query"
               placeholder="Search patient by name, hospital no. or phone…"
               aria-label="Search patients"
               autocomplete="off">
        @if(!empty($query))
            <span class="input-group-text bg-transparent border-0 cursor-pointer" wire:click="$set('query','')">
                <i class="ti tabler-x text-muted small"></i>
            </span>
        @endif
    </div>

    {{-- Results dropdown --}}
    @if(!empty($results))
        <div class="dropdown-menu show w-100 shadow-lg border-0 mt-2 py-2 rounded-3"
             style="z-index: 1060; max-height: 420px; overflow-y: auto;">
            @foreach($results as $patient)
                <a class="dropdown-item d-flex align-items-center gap-3 py-2 px-3"
                   href="javascript:void(0)"
                   wire:click="selectPatient({{ $patient->id }})">

                    {{-- Avatar --}}
                    <div class="avatar avatar-sm flex-shrink-0">
                        <span class="avatar-initial rounded-circle bg-label-primary">
                            {{ strtoupper(substr($patient->user->firstname ?? '?', 0, 1)) }}{{ strtoupper(substr($patient->user->lastname ?? '', 0, 1)) }}
                        </span>
                    </div>

                    {{-- Details --}}
                    <div class="flex-grow-1 overflow-hidden">
                        <div class="fw-semibold text-heading text-truncate">
                            {{ $patient->user->firstname }} {{ $patient->user->lastname }}
                        </div>
                        <div class="d-flex align-items-center gap-2 mt-1 flex-wrap">
                            <small class="text-muted">
                                <i class="ti tabler-id-badge me-1"></i>{{ $patient->hospital_no ?? '—' }}
                            </small>
                            @if($patient->phone)
                                <small class="text-muted">
                                    <i class="ti tabler-phone me-1"></i>{{ $patient->phone }}
                                </small>
                            @elseif($patient->user?->phone)
                                <small class="text-muted">
                                    <i class="ti tabler-phone me-1"></i>{{ $patient->user->phone }}
                                </small>
                            @endif
                        </div>
                    </div>

                    <i class="ti tabler-chevron-right text-muted flex-shrink-0"></i>
                </a>
            @endforeach
        </div>

    @elseif(strlen(trim($query)) >= 2)
        <div class="dropdown-menu show w-100 shadow-lg border-0 mt-2 py-4 text-center rounded-3"
             style="z-index: 1060;">
            <i class="ti tabler-user-search d-block mb-2 text-muted" style="font-size:1.5rem;"></i>
            <small class="text-muted">No patients found for "<strong>{{ $query }}</strong>"</small>
        </div>
    @endif

</div>
