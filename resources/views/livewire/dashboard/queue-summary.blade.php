<div>
    <!-- Queue Summary Card -->
    <div class="card bg-primary text-white overflow-hidden">
        <div class="card-header border-0">
            <h6 class="mb-0"><i class="ti tabler-clock me-2"></i> Active Waiting List</h6>
        </div>
        <div class="card-body p-3">
            <div class="row align-items-center">
                <div class="col-6">
                    <h3 class="mb-0">{{ $activeWaitingCount }}</h3>
                    <small class="opacity-75">Waiting</small>
                </div>
                <div class="col-6 text-end">
                    <a href="{{ route('app.waiting-list') }}" class="small text-white opacity-75 hover-opacity-100">
                        View All
                        <i class="ti tabler-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>

    @can('view-queue')
    <!-- Recent Queue Entries -->
    <div class="card mt-3 overflow-hidden">
        <div class="card-header border-0">
            <h6 class="mb-0">Recent Queue Entries</h6>
        </div>
        <div class="card-body p-3">
            <div class="table-responsive">
                <table class="table table-borderless mb-0 small">
                    <tbody>
                        @foreach($recentQueueEntries as $entry)
                        <tr>
                            <td class="fw-medium">
                                @if($entry->patient)
                                    {{ \Illuminate\Support\Str::limit($entry->patient->user->FullName() ?? '', 18) }}
                                @else
                                    --
                                @endif
                            </td>
                            <td class="text-capitalize text-primary">
                                {{ ucfirst($entry->service_type) }}
                            </td>
                            <td class="text-success">
                                {{ $entry->queue_number ?? '—' }}
                            </td>
                            <td>
                                <span class="badge bg-label-primary text-capitalize">
                                    {{ ucfirst($entry->status) }}
                                </span>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endcan
</div>
