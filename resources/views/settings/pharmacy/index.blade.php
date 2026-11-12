@extends('layouts.app')

@section('title', 'Pharmacy Settings')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="py-3 mb-0">
            <span class="text-muted fw-light">Settings /</span> Pharmacy
        </h4>
        <a href="{{ route('app.settings.index') }}" class="btn btn-label-secondary">
            <i class="ti tabler-arrow-left me-1"></i> Back to Settings
        </a>
    </div>

    <!-- First row: Stores and Categories -->
    <div class="row g-6 mb-6">
        <div class="col-md-6">
            <livewire:settings.pharmacy.store-manager />
        </div>
        <div class="col-md-6">
            <livewire:settings.pharmacy.category-manager />
        </div>
    </div>

    <!-- Second row: Generic Drugs -->
    <div class="row g-6 mb-6">
        <div class="col-md-12">
            <livewire:settings.pharmacy.generic-manager />
        </div>
    </div>

    <!-- Third row: Drug Database -->
    <div class="row g-6 mb-6">
        <div class="col-md-12">
            <livewire:settings.pharmacy.drug-manager />
        </div>
    </div>

    <!-- Fourth row: Drug Batches -->
    <div class="row g-6 mb-6">
        <div class="col-md-12">
            <livewire:settings.pharmacy.batch-manager />
        </div>
    </div>

    <!-- Fifth row: Drug Forms, UOMs, and Manufacturers -->
    <div class="row g-6">
        <div class="col-md-4">
            <livewire:settings.pharmacy.drug-form-manager />
        </div>
        <div class="col-md-4">
            <livewire:settings.pharmacy.drug-uom-manager />
        </div>
        <div class="col-md-4">
            <livewire:settings.pharmacy.drug-manufacturer-manager />
        </div>
    </div>
</div>
@endsection
