@props([
    'label',
    'value',
    'icon' => 'tabler-chart-bar',
    'color' => 'primary',
    'prefix' => '',
    'suffix' => '',
    'col' => 'col-md-3',
])

<div class="{{ $col }}">
    <div class="card h-100">
        <div class="card-body">
            <div class="d-flex align-items-center">
                <div class="avatar avatar-md me-3 bg-label-{{ $color }}">
                    <i class="ti {{ $icon }} icon-md"></i>
                </div>
                <div>
                    <small class="text-muted d-block">{{ $label }}</small>
                    <h4 class="mb-0">{{ $prefix }}{{ $value }}{{ $suffix }}</h4>
                </div>
            </div>
        </div>
    </div>
</div>
