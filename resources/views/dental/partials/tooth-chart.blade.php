@php
    // $findings: array of tooth_number => status (decay|missing|filled|crown|planned)
    // $editable: bool — interactive chart that writes JSON to hidden input
    // $inputName: hidden input name (default 'tooth_findings')
    $findings = $findings ?? [];
    $editable = $editable ?? false;
    $inputName = $inputName ?? 'tooth_findings';

    $statusClasses = [
        'decay'   => 'bg-label-danger',
        'missing' => 'bg-label-dark',
        'filled'  => 'bg-label-primary',
        'crown'   => 'bg-label-warning',
        'planned' => 'bg-label-info',
    ];

    $upper = [18, 17, 16, 15, 14, 13, 12, 11, 21, 22, 23, 24, 25, 26, 27, 28];
    $lower = [48, 47, 46, 45, 44, 43, 42, 41, 31, 32, 33, 34, 35, 36, 37, 38];
@endphp

<div class="tooth-chart {{ $editable ? 'tooth-chart-editable' : '' }}" data-tooth-chart>
    <div class="d-flex flex-column align-items-center gap-1">
        {{-- Upper arch --}}
        <div class="d-flex gap-1">
            @foreach ($upper as $i => $tooth)
                @if ($i === 8)<div style="width:14px"></div>@endif
                @php $status = $findings[$tooth] ?? null; @endphp
                <button type="button"
                        class="tooth-btn {{ $status ? ($statusClasses[$status] ?? 'bg-label-secondary') : 'btn-outline-secondary' }}"
                        data-tooth="{{ $tooth }}"
                        data-status="{{ $status }}"
                        title="Tooth {{ $tooth }}{{ $status ? ' — ' . ucfirst($status) : '' }}"
                        {{ $editable ? '' : 'disabled' }}>{{ $tooth }}</button>
            @endforeach
        </div>
        <div class="border rounded-pill w-100 my-1" style="height:4px; max-width:340px;"></div>
        {{-- Lower arch --}}
        <div class="d-flex gap-1">
            @foreach ($lower as $i => $tooth)
                @if ($i === 8)<div style="width:14px"></div>@endif
                @php $status = $findings[$tooth] ?? null; @endphp
                <button type="button"
                        class="tooth-btn {{ $status ? ($statusClasses[$status] ?? 'bg-label-secondary') : 'btn-outline-secondary' }}"
                        data-tooth="{{ $tooth }}"
                        data-status="{{ $status }}"
                        title="Tooth {{ $tooth }}{{ $status ? ' — ' . ucfirst($status) : '' }}"
                        {{ $editable ? '' : 'disabled' }}>{{ $tooth }}</button>
            @endforeach
        </div>
    </div>

    <div class="d-flex flex-wrap gap-3 justify-content-center mt-2 small">
        <span><span class="badge bg-label-danger">&nbsp;</span> Decay</span>
        <span><span class="badge bg-label-dark">&nbsp;</span> Missing</span>
        <span><span class="badge bg-label-primary">&nbsp;</span> Filled</span>
        <span><span class="badge bg-label-warning">&nbsp;</span> Crown</span>
        <span><span class="badge bg-label-info">&nbsp;</span> Planned</span>
        @if ($editable)
            <span class="text-muted">Click a tooth to cycle its status.</span>
        @endif
    </div>

    @if ($editable)
        <input type="hidden" name="{{ $inputName }}" class="tooth-findings-input" value="{{ json_encode($findings) }}">
    @endif
</div>

@if ($editable)
@once
@push('css')
<style>
.tooth-btn {
    width: 34px;
    height: 34px;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 600;
    padding: 0;
    line-height: 1;
}
.tooth-chart-editable .tooth-btn:not(:disabled) { cursor: pointer; }
</style>
@endpush
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-tooth-chart].tooth-chart-editable').forEach(function (chart) {
        if (chart.dataset.initialized) return;
        chart.dataset.initialized = '1';

        var cycle = [null, 'decay', 'missing', 'filled', 'crown', 'planned'];
        var classes = {
            decay: 'bg-label-danger',
            missing: 'bg-label-dark',
            filled: 'bg-label-primary',
            crown: 'bg-label-warning',
            planned: 'bg-label-info'
        };
        var statusLabels = { decay: 'Decay', missing: 'Missing', filled: 'Filled', crown: 'Crown', planned: 'Planned' };
        var input = chart.querySelector('.tooth-findings-input');

        function sync() {
            var findings = {};
            chart.querySelectorAll('.tooth-btn').forEach(function (btn) {
                var s = btn.dataset.status;
                if (s) findings[btn.dataset.tooth] = s;
            });
            if (input) input.value = JSON.stringify(findings);
        }

        chart.querySelectorAll('.tooth-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var current = btn.dataset.status || null;
                var next = cycle[(cycle.indexOf(current) + 1) % cycle.length];
                btn.dataset.status = next || '';
                btn.classList.remove('btn-outline-secondary', 'bg-label-danger', 'bg-label-dark', 'bg-label-primary', 'bg-label-warning', 'bg-label-info', 'bg-label-secondary');
                btn.classList.add(next ? (classes[next] || 'bg-label-secondary') : 'btn-outline-secondary');
                btn.title = 'Tooth ' + btn.dataset.tooth + (next ? ' — ' + statusLabels[next] : '');
                sync();
            });
        });
    });
});
</script>
@endpush
@endonce
@endif
