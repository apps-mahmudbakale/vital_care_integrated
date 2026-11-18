{{-- Header figures for the current filter selection. --}}
<div class="d-flex flex-wrap gap-4" data-bills-summary>
    <div>
        <div class="text-muted small">Bills</div>
        <h5 class="mb-0">{{ number_format($summary['count']) }}</h5>
    </div>
    <div>
        <div class="text-muted small">Outstanding</div>
        <h5 class="mb-0 text-warning">₦{{ number_format($summary['outstanding'], 2) }}</h5>
    </div>
    <div>
        <div class="text-muted small">Covered by sponsor</div>
        <h5 class="mb-0 text-success">₦{{ number_format($summary['covered'], 2) }}</h5>
    </div>
</div>
