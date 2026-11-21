<div>
    <div class="card mb-4">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h5 class="mb-1">Enrollment {{ $enrollment->enrollment_no }}</h5>
                <small class="text-muted">Started {{ $enrollment->start_date?->format('M d, Y') ?? 'N/A' }}</small>
            </div>
            <div class="d-flex flex-wrap gap-2">
                @if($enrollment->is_active)
                    <span class="badge bg-label-success">Active episode</span>
                @else
                    <span class="badge bg-label-secondary">Closed episode</span>
                @endif
                <span class="badge {{ $packagePaid ? 'bg-label-success' : 'bg-label-danger' }}">
                    {{ $packagePaid ? 'Package paid' : 'Payment pending' }}
                </span>
            </div>
        </div>

        <div class="card-body">
            <div class="row g-3 mb-4">
                <div class="col-md-2"><strong class="d-block text-muted small">LMP</strong>{{ $enrollment->lmp?->format('M d, Y') ?? 'N/A' }}</div>
                <div class="col-md-2"><strong class="d-block text-muted small">EDD</strong>{{ $edd }}</div>
                <div class="col-md-2"><strong class="d-block text-muted small">Gestational age</strong>{{ $gestationalAge }}</div>
                <div class="col-md-2"><strong class="d-block text-muted small">Gravida / Parity</strong>{{ $enrollment->gravida_label ?? 'N/A' }} / {{ $enrollment->parity_label ?? 'N/A' }}</div>
                <div class="col-md-2"><strong class="d-block text-muted small">Pregnancy</strong>{{ $enrollment->current_pregnancy_label ?? 'N/A' }}</div>
                <div class="col-md-2"><strong class="d-block text-muted small">Package</strong>{{ $enrollment->package?->name ?? 'N/A' }}</div>
            </div>

            <div class="d-flex flex-wrap gap-2 mb-4">
                @can('create-antenatal')
                    @if($enrollment->is_active)
                        <a href="{{ route('app.antenatal-enrollments.visits.create', $enrollment) }}" class="btn btn-primary btn-sm">
                            <i class="ti tabler-plus me-1"></i> Record visit
                        </a>
                    @endif
                @endcan
                <button type="button" class="btn btn-label-info btn-sm" wire:click="$set('showDetails', true)">Details</button>
                <button type="button" class="btn btn-label-info btn-sm" wire:click="$set('showHistory', true)">History</button>
                @can('update-antenatal')
                    <a href="{{ route('app.antenatal-enrollments.edit', $enrollment) }}" class="btn btn-label-warning btn-sm">Edit enrollment</a>
                    @if($enrollment->is_active)
                        <button type="button" class="btn btn-label-success btn-sm" wire:click="completeEnrollment"
                                wire:confirm="Close this antenatal episode?">Close episode</button>
                    @else
                        <button type="button" class="btn btn-label-info btn-sm" wire:click="reopenEnrollment"
                                wire:confirm="Reopen this antenatal episode?">Reopen episode</button>
                    @endif
                @endcan
                @can('delete-antenatal')
                    <button type="button" class="btn btn-label-danger btn-sm" wire:click="deleteEnrollment"
                            wire:confirm="Delete this enrollment and all of its visits?">Delete</button>
                @endcan
            </div>

            @if(!$packagePaid)
                <div class="alert alert-warning py-2" role="alert">
                    Package payment is pending. Coverage will not apply until the package bill is settled.
                </div>
            @endif

            <ul class="nav nav-tabs" role="tablist">
                @foreach(['visits' => 'Visits', 'diagnoses' => 'Diagnoses', 'lab' => 'Lab', 'imaging' => 'Imaging', 'pharmacy' => 'Pharmacy', 'bills' => 'Bills', 'notes' => 'Notes'] as $key => $label)
                    <li class="nav-item">
                        <button type="button" class="nav-link {{ $tab === $key ? 'active' : '' }}"
                                wire:click="setTab('{{ $key }}')">{{ $label }}</button>
                    </li>
                @endforeach
            </ul>

            <div class="pt-4">
                @if($tab === 'visits')
                    <livewire:antenatal.visit-list :enrollment="$enrollment" />
                @elseif($tab === 'diagnoses')
                    <div class="table-responsive">
                        <table class="table table-sm table-hover mb-0">
                            <thead><tr><th>Date</th><th>Diagnosis</th><th>Status</th><th>Notes</th></tr></thead>
                            <tbody>
                                @forelse($diagnoses as $diagnosis)
                                    <tr>
                                        <td>{{ $diagnosis->created_at?->format('M d, Y') }}</td>
                                        <td>{{ $diagnosis->icd10?->name }} ({{ $diagnosis->icd10?->number }})</td>
                                        <td>{{ ucfirst($diagnosis->status) }}</td>
                                        <td>{{ $diagnosis->notes }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center text-muted">No diagnoses recorded.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                @elseif($tab === 'lab')
                    <div class="table-responsive">
                        <table class="table table-sm table-hover mb-0">
                            <thead><tr><th>Date</th><th>Test</th><th>Priority</th><th>Status</th></tr></thead>
                            <tbody>
                                @forelse($labRequests as $request)
                                    <tr>
                                        <td>{{ $request->created_at?->format('M d, Y') }}</td>
                                        <td>{{ $request->test?->name ?? 'N/A' }}</td>
                                        <td>{{ $request->priority }}</td>
                                        <td>{{ $request->status }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center text-muted">No lab requests.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                @elseif($tab === 'imaging')
                    <div class="table-responsive">
                        <table class="table table-sm table-hover mb-0">
                            <thead><tr><th>Date</th><th>Scan</th><th>Priority</th><th>Status</th></tr></thead>
                            <tbody>
                                @forelse($radiologyRequests as $request)
                                    <tr>
                                        <td>{{ $request->created_at?->format('M d, Y') }}</td>
                                        <td>{{ $request->test?->name ?? 'N/A' }}</td>
                                        <td>{{ $request->priority }}</td>
                                        <td>{{ $request->status }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center text-muted">No imaging requests.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                @elseif($tab === 'pharmacy')
                    <div class="table-responsive">
                        <table class="table table-sm table-hover mb-0">
                            <thead><tr><th>Date</th><th>Drug</th><th>Dosage</th><th>Status</th></tr></thead>
                            <tbody>
                                @forelse($drugRequests as $request)
                                    <tr>
                                        <td>{{ $request->created_at?->format('M d, Y') }}</td>
                                        <td>{{ $request->drug?->name ?? $request->generic?->name ?? 'N/A' }}</td>
                                        <td>{{ $request->dosage }}</td>
                                        <td>{{ $request->status }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center text-muted">No pharmacy requests.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                @elseif($tab === 'bills')
                    <div class="table-responsive">
                        <table class="table table-sm table-hover mb-0">
                            <thead><tr><th>Reference</th><th>Service</th><th>Amount</th><th>Status</th></tr></thead>
                            <tbody>
                                @forelse($bills as $bill)
                                    <tr>
                                        <td>{{ $bill->bill_ref }}</td>
                                        <td>{{ $bill->service }}</td>
                                        <td>₦{{ number_format($bill->amount, 2) }}</td>
                                        <td>{{ $bill->status }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center text-muted">No bills linked to this episode.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                @else
                    <livewire:patients.antenatal-notes :enrollment="$enrollment" />
                @endif
            </div>

            @if(count($usageData))
                <h6 class="mt-5 mb-3">Package usage</h6>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Service</th><th>Limit</th><th>Used</th><th>Remaining</th></tr></thead>
                        <tbody>
                            @foreach($usageData as $item)
                                <tr>
                                    <td>{{ $item['name'] }}</td>
                                    <td>{{ $item['limit'] ?? 'Unlimited' }}</td>
                                    <td>{{ $item['used'] }}</td>
                                    <td>{{ $item['remaining'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    @if($showDetails)
        <div class="modal d-block" tabindex="-1" style="background: rgba(0,0,0,.5)">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Enrollment details</h5>
                        <button type="button" class="btn-close" wire:click="$set('showDetails', false)"></button>
                    </div>
                    <div class="modal-body">
                        <livewire:antenatal.enrollment-details :enrollment="$enrollment" />
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if($showHistory)
        <div class="modal d-block" tabindex="-1" style="background: rgba(0,0,0,.5)">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Enrollment history</h5>
                        <button type="button" class="btn-close" wire:click="$set('showHistory', false)"></button>
                    </div>
                    <div class="modal-body">
                        @if($enrollment->patient)
                            <livewire:antenatal.enrollment-history :patient="$enrollment->patient" />
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
