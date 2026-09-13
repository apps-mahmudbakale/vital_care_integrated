 <div class="row">
            <div class="col-md-12">
                <div class="card mb-4">
                    <div class="card-body">
                        <div class="d-flex align-items-center mb-4">
                            <div class="avatar avatar-md me-2">
                                <span class="avatar-initial rounded-circle bg-label-primary">{{ substr($patient->user->firstname, 0, 1) }}</span>
                            </div>
                            <div>
                                <h5 class="mb-0">{{ $patient->user->FullName() }}</h5>
                                <small class="text-muted">Card No: {{ $patient->card_number }}</small>
                            </div>
                        </div>

                        @livewire('consumable-request-form', ['patientId' => $patient->id])
                    </div>
                </div>
            </div>
        </div>
