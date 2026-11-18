@extends('layouts.app')

@section('title', 'Bills Awaiting Review')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-start flex-wrap gap-3">
            <div>
                <h5 class="mb-1">Bills Awaiting Review</h5>
                <p class="text-muted mb-0 small">Charges the biller held back before the sponsor sees them. Approve in bulk or authorise one by one.</p>
            </div>
            @include('insurance.partials.summary')
        </div>
        @include('insurance.partials.tabs', ['current' => 'reviews'])
    </div>

    <div class="card">
        @include('insurance.partials.filter-bar')
        @include('insurance.partials.bills-body')
    </div>
</div>
@endsection
