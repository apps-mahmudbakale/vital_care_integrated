@extends('layouts.app')

@section('title', 'Insurance Bills')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-start flex-wrap gap-3">
            <div>
                <h5 class="mb-1">Insurance Bills</h5>
                <p class="text-muted mb-0 small">Charges covered by a sponsor plan, grouped for authorisation and invoicing.</p>
            </div>
            @include('insurance.partials.summary')
        </div>
        @include('insurance.partials.tabs', ['current' => 'bills'])
    </div>

    <div class="card">
        @include('insurance.partials.filter-bar')
        @include('insurance.partials.bills-body')
    </div>
</div>
@endsection
