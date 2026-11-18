@php($current = $current ?? 'bills')
<ul class="nav nav-tabs mb-0" role="tablist">
    <li class="nav-item">
        <a class="nav-link {{ $current === 'bills' ? 'active' : '' }}" href="{{ route('app.insurance.bills') }}">
            <i class="ti tabler-file-invoice me-1"></i> Insurance Bills
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $current === 'reviews' ? 'active' : '' }}" href="{{ route('app.insurance.reviews') }}">
            <i class="ti tabler-clipboard-check me-1"></i> Awaiting Review
            @if(($reviewCount ?? 0) > 0)
                <span class="badge rounded-pill bg-label-warning ms-1">{{ $reviewCount }}</span>
            @endif
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $current === 'debtors' ? 'active' : '' }}" href="{{ route('app.insurance.debtors') }}">
            <i class="ti tabler-building-bank me-1"></i> Insurance Debtors
        </a>
    </li>
    <li class="nav-item ms-auto">
        <a class="nav-link" href="{{ route('app.billing.sponsors') }}">
            Sponsor Statements <i class="ti tabler-arrow-up-right ms-1"></i>
        </a>
    </li>
</ul>
