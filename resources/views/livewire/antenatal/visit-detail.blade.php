<div>
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <div>
                <h5 class="mb-0">Visit #{{ $visit->visit_no }}</h5>
                <small class="text-muted">{{ $visit->visit_date?->format('M d, Y h:i A') }}</small>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('app.antenatal-enrollments.show', $enrollment) }}" class="btn btn-sm btn-label-secondary">Back to profile</a>
                @can('update-antenatal')
                    @if($visit->status === \App\Models\AntenatalVisit::STATUS_DRAFT)
                        <a href="{{ route('app.antenatal-enrollments.visits.edit', ['visit' => $visit]) }}" class="btn btn-sm btn-label-warning">Continue visit</a>
                    @endif
                @endcan
                @can('delete-antenatal')
                    <button type="button" class="btn btn-sm btn-label-danger" wire:click="deleteVisit"
                            wire:confirm="Delete this visit?">Delete</button>
                @endcan
            </div>
        </div>
        <div class="card-body">
            <div class="row g-3 mb-4">
                <div class="col-md-2"><strong class="d-block text-muted small">Status</strong>{{ ucfirst($visit->status) }}</div>
                <div class="col-md-2"><strong class="d-block text-muted small">Weight</strong>{{ $visit->weight_kg ?? '—' }} kg</div>
                <div class="col-md-2"><strong class="d-block text-muted small">BP</strong>{{ $visit->systolic ?? '—' }}/{{ $visit->diastolic ?? '—' }}</div>
                <div class="col-md-2"><strong class="d-block text-muted small">Pulse</strong>{{ $visit->pulse ?? '—' }}</div>
                <div class="col-md-2"><strong class="d-block text-muted small">Fundal height</strong>{{ $visit->fundal_height_cm ?? '—' }} cm</div>
                <div class="col-md-2"><strong class="d-block text-muted small">FHR</strong>{{ $visit->fetal_heart_rate ?? '—' }}</div>
            </div>

            <h6 class="mt-4">Assessment</h6>
            <div class="border rounded p-3 mb-3">{!! $visit->complaint ? nl2br(e(strip_tags($visit->complaint))) : '—' !!}</div>
            <h6 class="mt-4">Plan</h6>
            <div class="border rounded p-3 mb-3">{!! $visit->plan ? nl2br(e(strip_tags($visit->plan))) : '—' !!}</div>

            <div class="row g-4">
                <div class="col-md-6">
                    <h6>Diagnoses</h6>
                    <ul class="list-unstyled">
                        @forelse($visit->diagnoses as $diagnosis)
                            <li>{{ $diagnosis->icd10?->name }} <span class="text-muted">({{ $diagnosis->status }})</span></li>
                        @empty
                            <li class="text-muted">None</li>
                        @endforelse
                    </ul>
                </div>
                <div class="col-md-6">
                    <h6>Investigations</h6>
                    <ul class="list-unstyled">
                        @forelse($visit->labRequests as $request)
                            <li>Lab: {{ $request->test?->name }}</li>
                        @empty
                        @endforelse
                        @forelse($visit->radiologyRequests as $request)
                            <li>Scan: {{ $request->test?->name }}</li>
                        @empty
                        @endforelse
                        @if($visit->labRequests->isEmpty() && $visit->radiologyRequests->isEmpty())
                            <li class="text-muted">None</li>
                        @endif
                    </ul>
                </div>
                <div class="col-md-6">
                    <h6>Prescriptions</h6>
                    <ul class="list-unstyled">
                        @forelse($visit->drugRequests as $request)
                            <li>{{ $request->drug?->name ?? $request->generic?->name ?? 'Drug' }} — {{ $request->dosage }}</li>
                        @empty
                            <li class="text-muted">None</li>
                        @endforelse
                    </ul>
                </div>
                <div class="col-md-6">
                    <h6>Notes</h6>
                    <ul class="list-unstyled">
                        @forelse($visit->notes as $note)
                            <li>{{ $note->note }} <small class="text-muted">— {{ $note->user?->FullName() ?? 'Unknown' }}</small></li>
                        @empty
                            <li class="text-muted">None</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
