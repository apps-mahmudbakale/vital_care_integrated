<div>
    <div class="card">
        <div class="card-header border-bottom">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="card-title mb-0">Procedure Orders</h5>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newProcedureModal">
                    <i class="ti tabler-plus me-1"></i> New Procedure Request
                </button>
            </div>

            {{-- Status Tabs --}}
            <ul class="nav nav-tabs" role="tablist">
                @foreach(['pending' => ['Pending', 'tabler-clock'], 'in_progress' => ['In Progress', 'tabler-player-play'], 'completed' => ['Completed', 'tabler-check'], 'cancelled' => ['Cancelled', 'tabler-x']] as $key => [$label, $icon])
                    <li class="nav-item">
                        <button type="button"
                                class="nav-link {{ $status === $key ? 'active' : '' }}"
                                wire:click="setStatus('{{ $key }}')"
                                role="tab">
                            <i class="ti {{ $icon }} me-1"></i> {{ $label }}
                            @if(($statusCounts[$key] ?? 0) > 0)
                                <span class="badge rounded-pill bg-label-secondary ms-1">{{ $statusCounts[$key] }}</span>
                            @endif
                        </button>
                    </li>
                @endforeach
            </ul>
        </div>

        <div class="card-body">
            {{-- Filters --}}
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <label class="form-label" for="po-search">Search</label>
                    <input type="text" id="po-search" wire:model.live.debounce.400ms="search"
                           class="form-control" placeholder="Search by patient name or hospital no...">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="po-procedure-filter">Procedure</label>
                    <select id="po-procedure-filter" wire:model.live="procedure_id" class="form-select">
                        <option value="">All Procedures</option>
                        @foreach($procedures as $procedure)
                            <option value="{{ $procedure->id }}">{{ $procedure->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="po-per-page">Per Page</label>
                    <select id="po-per-page" wire:model.live="perPage" class="form-select">
                        <option value="10">10</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    @if($search !== '' || $procedure_id !== '')
                        <button type="button" class="btn btn-label-secondary" wire:click="clearFilters">
                            <i class="ti tabler-x me-1"></i> Clear
                        </button>
                    @endif
                </div>
            </div>

            {{-- Table --}}
            <div class="table-responsive">
                <table class="table table-hover border-top">
                    <thead>
                        <tr>
                            <th class="dt-orderable-asc dt-orderable-desc {{ $sortBy === 'created_at' ? 'dt-ordering-' . $sortDirection : '' }}">
                                <span class="dt-column-title" role="button" wire:click="setSortBy('created_at')">Date</span>
                                <span class="dt-column-order"></span>
                            </th>
                            <th class="dt-orderable-asc dt-orderable-desc {{ $sortBy === 'patient_name' ? 'dt-ordering-' . $sortDirection : '' }}">
                                <span class="dt-column-title" role="button" wire:click="setSortBy('patient_name')">Patient</span>
                                <span class="dt-column-order"></span>
                            </th>
                            <th class="dt-orderable-asc dt-orderable-desc {{ $sortBy === 'procedure_name' ? 'dt-ordering-' . $sortDirection : '' }}">
                                <span class="dt-column-title" role="button" wire:click="setSortBy('procedure_name')">Procedure</span>
                                <span class="dt-column-order"></span>
                            </th>
                            <th class="dt-orderable-asc dt-orderable-desc {{ $sortBy === 'doctor_name' ? 'dt-ordering-' . $sortDirection : '' }}">
                                <span class="dt-column-title" role="button" wire:click="setSortBy('doctor_name')">Ordering Dr.</span>
                                <span class="dt-column-order"></span>
                            </th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($orders as $order)
                            <tr>
                                <td>{{ $order->created_at->format('d M Y H:i') }}</td>
                                <td>
                                    <div class="d-flex justify-content-start align-items-center user-name">
                                        <div class="avatar-wrapper">
                                            <div class="avatar avatar-sm me-4">
                                                <span class="avatar-initial rounded-circle bg-label-primary">
                                                    {{ substr($order->patient->user->firstname ?? '', 0, 1) }}{{ substr($order->patient->user->lastname ?? '', 0, 1) }}
                                                </span>
                                            </div>
                                        </div>
                                        <div class="d-flex flex-column">
                                            <a href="{{ route('app.patients.show', $order->patient_id) }}" class="text-heading text-truncate">
                                                <span class="fw-medium">{{ $order->patient->user->FullName() ?? 'Unknown' }}</span>
                                            </a>
                                            <small>{{ app(App\Settings\SystemSettings::class)->hospital_number_prefix }}{{ $order->patient->hospital_no }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="fw-medium">{{ $order->procedure->name ?? '—' }}</span>
                                </td>
                                <td>{{ trim(($order->user->firstname ?? '') . ' ' . ($order->user->lastname ?? '')) ?: '—' }}</td>
                                <td>
                                    <a href="{{ route('app.procedure-orders.show', $order->id) }}" class="btn btn-sm btn-primary">
                                        <i class="icon-base ti tabler-eye icon-xs me-1"></i> View
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-5">
                                    No {{ ucfirst(str_replace('_', ' ', $status)) }} procedures found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mt-4">
                <div class="text-muted small">
                    Showing {{ $orders->firstItem() ?? 0 }} to {{ $orders->lastItem() ?? 0 }} of {{ $orders->total() }} entries
                </div>
                {{ $orders->links() }}
            </div>
        </div>
    </div>
</div>

@script
<script>
    // Persist the selected status tab in the URL hash (no query params) so
    // refresh and browser back/forward restore it.
    (() => {
        const VALID_STATUSES = ['pending', 'in_progress', 'completed', 'cancelled'];

        const syncStatusFromHash = () => {
            const hash = window.location.hash.replace('#', '');
            if (VALID_STATUSES.includes(hash) && hash !== $wire.get('status')) {
                $wire.call('setStatus', hash);
            }
        };

        $wire.on('procedure-status-changed', () => {
            const status = $wire.get('status');
            if (window.location.hash !== '#' + status) {
                history.pushState(null, '', '#' + status);
            }
        });

        window.addEventListener('hashchange', syncStatusFromHash);
        window.addEventListener('popstate', syncStatusFromHash);

        syncStatusFromHash();
    })();
</script>
@endscript
