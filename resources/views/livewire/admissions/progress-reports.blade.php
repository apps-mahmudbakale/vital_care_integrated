<div>
        <div class="card-header flex-column flex-md-row d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">Progress Reports</h5>
            <div class="d-flex gap-2">
                <button class="btn btn-primary"
                        data-bs-toggle="modal"
                        data-bs-target="#global-modal"
                        data-url="{{ route('app.admissions.progress-report-modal', $admission->id) }}">
                    <i class="ti tabler-plus me-1"></i> Add Progress Report
                </button>
            </div>
        </div>
        <div class="card-body">
            @if (session()->has('success'))
                <div class="alert alert-success alert-dismissible" role="alert">
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            <div class="table-responsive">
                <table class="table table-hover table-striped">
                    <thead class="table-light">
                        <tr>
                            <th>Date</th>
                            <th>Progress Note</th>
                            <th>Treatment Plan</th>
                            <th>User</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($admission->progressReports->sortByDesc('created_at') as $pReport)
                        <tr>
                            <td>
                                <small class="text-muted">{{ $pReport->created_at->format('d M Y') }}</small>
                                <br>
                                <small class="text-muted">{{ $pReport->created_at->format('H:i') }}</small>
                            </td>
                            <td>
                                <small class="text-truncate d-block" style="max-width: 200px;" title="{{ $pReport->note }}">
                                    {!! $pReport->note !!}
                                </small>
                            </td>
                            <td>
                                @if($pReport->treatment_plan)
                                    <small class="text-truncate d-block" style="max-width: 200px;" title="{{ $pReport->treatment_plan }}">
                                        {!! $pReport->treatment_plan !!}
                                    </small>
                                @else
                                    <small class="text-muted">-</small>
                                @endif
                            </td>
                            <td>
                                <small>{{ $pReport->user->FullName() }}</small>
                            </td>
                            <td class="text-center">
                                <button class="btn btn-sm btn-label-info"
                                        data-url="{{ route('app.admissions.progress.details', $pReport->id) }}"
                                        data-bs-toggle="modal"
                                        data-bs-target="#global-modal"
                                        title="View Details">
                                    <i class="ti tabler-eye me-1"></i> View
                                </button>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="text-center py-5 text-muted">
                                <i class="ti tabler-inbox fs-1 mb-3 d-block"></i>
                                No progress reports filed yet.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

</div>
