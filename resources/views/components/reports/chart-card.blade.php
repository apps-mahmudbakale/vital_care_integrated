@props([
    'chart',
    'title',
    'col' => 'col-md-6',
])

<div class="{{ $col }}">
    <div class="card h-100">
        <div class="card-header">
            <h5 class="card-title mb-0">{{ $title }}</h5>
        </div>
        <div class="card-body">
            {!! $chart->container() !!}
        </div>
    </div>
</div>

@push('scripts')
{!! $chart->script() !!}
@endpush
