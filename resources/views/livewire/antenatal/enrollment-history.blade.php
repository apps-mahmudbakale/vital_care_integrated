<div>
    <div class="table-responsive">
        <table class="table table-sm table-hover mb-0">
            <thead><tr><th>Enrollment</th><th>Package</th><th>Start</th><th>LMP</th><th>Status</th></tr></thead>
            <tbody>
                @forelse($enrollments as $item)
                    <tr>
                        <td>
                            <a href="{{ route('app.antenatal-enrollments.show', $item) }}">{{ $item->enrollment_no }}</a>
                        </td>
                        <td>{{ $item->package?->name ?? 'N/A' }}</td>
                        <td>{{ $item->start_date?->format('M d, Y') }}</td>
                        <td>{{ $item->lmp?->format('M d, Y') ?? 'N/A' }}</td>
                        <td>
                            <span class="badge {{ $item->is_active ? 'bg-label-success' : 'bg-label-secondary' }}">
                                {{ $item->is_active ? 'Active' : 'Closed' }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted">No previous enrollments.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
