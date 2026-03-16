@extends('layouts.app')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="py-3 mb-0">
            <span class="text-muted fw-light">Settings /</span> Consumables Inventory
        </h4>
        <a href="{{ route('app.settings.index') }}" class="btn btn-label-secondary">
            <i class="ti tabler-arrow-left me-1"></i> Back to Settings
        </a>
    </div>

    <!-- First row: Stores, Categories and Batches/Misc -->
    <div class="row g-6 mb-6">
        <div class="col-md-6">
             <!-- Reusing PharmacyStoreManager since stores are shared -->
            <livewire:settings.pharmacy.store-manager />
        </div>
        <div class="col-md-6">
            <livewire:settings.inventory.consumable-category-manager />
        </div>
    </div>

    <!-- Second row: Consumables Database -->
    <div class="row g-6 mb-6">
        <div class="col-md-12">
            @livewire('settings.inventory.consumable-manager')
        </div>
    </div>

    <!-- Third row: Batches -->
    <div class="row g-6 mb-6">
        <div class="col-md-12">
            @livewire('settings.inventory.consumable-batch-manager')
        </div>
    </div>
</div>
@endsection
