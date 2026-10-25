<div>
    <div class="table-responsive">
        <table class="table table-hover border-top">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Type</th>
                    <th>Clinic</th>
                    <th>Appt. Type</th>
                    <th>Specialty</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($history as $item)
                <tr>
                    <td>{{ \Carbon\Carbon::parse($item->date)->format('d M Y') }}</td>
                    <td><span class="badge bg-secondary">Appointment</span></td>
                    <td>{{ $item->clinic->name ?? '-' }}</td>
                    <td>{{ $item->appointmentType->name ?? '-' }}</td>
                    <td>{{ $item->specialty->name ?? '-' }}</td>

                    <td>
                        <span class="badge bg-label-info">Appt: {{ $item->status }}</span>
                    </td>
                    <td>
                        <span class="text-muted small">N/A</span>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="text-center text-muted py-5">No history found.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
