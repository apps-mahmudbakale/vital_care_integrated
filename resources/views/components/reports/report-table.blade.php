@props([
    'columns',
    'rows',
    'empty' => 'No records found for the selected filters.',
    'fit' => false,
])

@if($fit)
<style>
    .report-table-fit table th,
    .report-table-fit table td {
        white-space: normal;
        font-size: 0.8rem;
    }
</style>
@endif

<div class="table-responsive {{ $fit ? 'report-table-fit' : '' }}">
    <table class="table table-sm table-hover align-middle">
        <thead>
            <tr>
                @foreach($columns as $column)
                <th class="{{ ($column['align'] ?? null) === 'right' ? 'text-end' : '' }}">{{ $column['label'] }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
            <tr>
                @foreach($columns as $column)
                    @php
                        $key = $column['key'] ?? null;
                        $value = $key ? data_get($row, $key) : null;
                    @endphp
                    <td class="{{ ($column['align'] ?? null) === 'right' ? 'text-end' : '' }}">
                        @switch($column['format'] ?? 'text')
                            @case('name')
                                {{ trim((data_get($row, $column['first'] ?? 'firstname') ?? '').' '.(data_get($row, $column['last'] ?? 'lastname') ?? '')) ?: '—' }}
                                @break
                            @case('date')
                                {{ $value ? \Carbon\Carbon::parse($value)->format('Y-m-d') : '—' }}
                                @break
                            @case('datetime')
                                {{ $value ? \Carbon\Carbon::parse($value)->format('Y-m-d H:i') : '—' }}
                                @break
                            @case('time')
                                {{ $value ? \Carbon\Carbon::parse($value)->format('h:i A') : '—' }}
                                @break
                            @case('human')
                                {{ $value ? \Carbon\Carbon::parse($value)->diffForHumans() : '—' }}
                                @break
                            @case('number')
                                {{ number_format((float) ($value ?? 0)) }}
                                @break
                            @case('currency')
                                ₦{{ number_format((float) ($value ?? 0), 2) }}
                                @break
                            @case('badge')
                                <span class="badge bg-label-secondary">{{ $value ?: '—' }}</span>
                                @break
                            @case('flag')
                                <span class="badge bg-label-{{ (int) $value === 1 ? 'danger' : 'success' }}">{{ (int) $value === 1 ? 'Abnormal' : 'Normal' }}</span>
                                @break
                            @default
                                @if(isset($column['rangeTo']))
                                    {{ $value ?? '—' }} – {{ data_get($row, $column['rangeTo']) ?? '—' }}
                                @else
                                    {{ $value ?? '—' }}@if(isset($column['suffixKey']) && data_get($row, $column['suffixKey'])) {{ data_get($row, $column['suffixKey']) }}@endif
                                @endif
                        @endswitch
                    </td>
                @endforeach
            </tr>
            @empty
            <tr>
                <td colspan="{{ count($columns) }}" class="text-center text-muted py-4">{{ $empty }}</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if($rows instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator && $rows->total() > 0)
<div class="card-footer d-flex justify-content-between align-items-center">
    <small class="text-muted">{{ $rows->total() }} record{{ $rows->total() === 1 ? '' : 's' }}</small>
    {{ $rows->links() }}
</div>
@endif
