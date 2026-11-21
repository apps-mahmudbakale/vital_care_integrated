@props(['active'])

@php
$tabs = [
    'billing' => ['label' => 'Billing Overview', 'route' => 'app.reports.billing', 'icon' => 'tabler-receipt'],
    'revenue' => ['label' => 'Revenue Report', 'route' => 'app.reports.revenue', 'icon' => 'tabler-chart-bar'],
    'cashpoint-revenue' => ['label' => 'Cash Point Revenue', 'route' => 'app.reports.cashpoint-revenue', 'icon' => 'tabler-building-bank'],
    'cashier-end-of-day' => ['label' => 'Cashier End of Day', 'route' => 'app.reports.cashier-end-of-day', 'icon' => 'tabler-clock-check'],
    'billing.cancelled' => ['label' => 'Cancelled Bills', 'route' => 'app.reports.billing.cancelled', 'icon' => 'tabler-ban'],
    'billing.enrollees' => ['label' => 'Insurance Enrollees', 'route' => 'app.reports.billing.enrollees', 'icon' => 'tabler-shield-check'],
];
@endphp

<ul class="nav nav-tabs mb-4">
    @foreach($tabs as $key => $tab)
    <li class="nav-item">
        <a class="nav-link {{ $active === $key ? 'active' : '' }}" href="{{ route($tab['route']) }}">
            <i class="ti {{ $tab['icon'] }} me-1"></i> {{ $tab['label'] }}
        </a>
    </li>
    @endforeach
</ul>
