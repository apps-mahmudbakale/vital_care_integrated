<div>
    <dl class="row mb-0">
        <dt class="col-sm-4">Enrollment no.</dt><dd class="col-sm-8">{{ $enrollment->enrollment_no }}</dd>
        <dt class="col-sm-4">Patient</dt><dd class="col-sm-8">{{ $enrollment->patient?->user?->FullName() ?? 'N/A' }}</dd>
        <dt class="col-sm-4">Hospital no.</dt><dd class="col-sm-8">{{ $enrollment->patient?->hospital_no ?? 'N/A' }}</dd>
        <dt class="col-sm-4">Package</dt><dd class="col-sm-8">{{ $enrollment->package?->name ?? 'N/A' }}</dd>
        <dt class="col-sm-4">Start date</dt><dd class="col-sm-8">{{ $enrollment->start_date?->format('M d, Y') ?? 'N/A' }}</dd>
        <dt class="col-sm-4">LMP</dt><dd class="col-sm-8">{{ $enrollment->lmp?->format('M d, Y') ?? 'N/A' }}</dd>
        <dt class="col-sm-4">EDD</dt><dd class="col-sm-8">{{ $enrollment->edd?->format('M d, Y') ?? 'N/A' }}</dd>
        <dt class="col-sm-4">Gestational age</dt><dd class="col-sm-8">{{ $enrollment->gestational_age }}</dd>
        <dt class="col-sm-4">Gravida / Parity</dt><dd class="col-sm-8">{{ $enrollment->gravida_label ?? 'N/A' }} / {{ $enrollment->parity_label ?? 'N/A' }}</dd>
        <dt class="col-sm-4">Current pregnancy</dt><dd class="col-sm-8">{{ $enrollment->current_pregnancy_label ?? 'N/A' }}</dd>
        <dt class="col-sm-4">Alive / Miscarriage</dt><dd class="col-sm-8">{{ $enrollment->alive ?? 'N/A' }} / {{ $enrollment->miscarriage ?? 'N/A' }}</dd>
        <dt class="col-sm-4">Indication</dt><dd class="col-sm-8">{{ $enrollment->indication ?: 'N/A' }}</dd>
        <dt class="col-sm-4">Status</dt><dd class="col-sm-8">{{ $enrollment->is_active ? 'Active' : 'Closed' }}</dd>
    </dl>
</div>
