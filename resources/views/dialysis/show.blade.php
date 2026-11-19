@extends('layouts.app')

@section('title', 'Dialysis Session - ' . $patient->user->FullName())

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <!-- Header -->
    <div class="row">
        <div class="col-12">
            <div class="card mb-6">
                <div class="user-profile-header-banner" style="background-color: #00CFE8; height: 150px;"></div>
                <div class="user-profile-header d-flex flex-column flex-lg-row text-sm-start text-center mb-5">
                    <div class="flex-shrink-0 mt-n2 mx-sm-0 mx-auto">
                        <img src="{{ asset('assets/img/avatars/1.png') }}" alt="user image"
                            class="d-block h-auto ms-0 ms-sm-6 rounded-circle user-profile-img"
                            style="width: 120px; border: 5px solid #fff;" />
                    </div>
                    <div class="flex-grow-1 mt-3 mt-lg-5">
                        <div class="d-flex align-items-md-end align-items-sm-start align-items-center justify-content-md-between justify-content-start mx-5 flex-md-row flex-column gap-4">
                            <div class="user-profile-info">
                                <h4 class="mb-2 mt-lg-6">{{ $patient->user->FullName() }}
                                    <span class="badge {{ $dialysisSession->status_badge }} ms-2">
                                        {{ $dialysisSession->status_label }}
                                    </span>
                                </h4>
                                <ul class="list-inline mb-0 d-flex align-items-center flex-wrap justify-content-sm-start justify-content-center gap-4 my-2">
                                    <li class="list-inline-item d-flex gap-2 align-items-center">
                                        <i class="icon-base ti tabler-gender-female icon-lg"></i>
                                        <span class="fw-medium">{{ $patient->gender }}</span>
                                    </li>
                                    <li class="list-inline-item d-flex gap-2 align-items-center">
                                        <i class="icon-base ti tabler-id-badge icon-lg"></i>
                                        <span class="fw-medium">{{ $patient->hospital_no }}</span>
                                    </li>
                                    <li class="list-inline-item d-flex gap-2 align-items-center">
                                        <i class="icon-base ti tabler-droplet icon-lg"></i>
                                        <span class="fw-medium">{{ $dialysisSession->dialysis->name }}</span>
                                    </li>
                                    <li class="list-inline-item d-flex gap-2 align-items-center">
                                        <i class="icon-base ti tabler-calendar icon-lg"></i>
                                        <span class="fw-medium">Scheduled {{ $dialysisSession->scheduled_at?->format('d M Y H:i') ?? '—' }}</span>
                                    </li>
                                </ul>
                            </div>
                            <div class="d-flex flex-wrap gap-2 mb-1">
                                <a href="{{ route('app.dialysis.index') }}" class="btn btn-label-secondary">
                                    <i class="icon-base ti tabler-arrow-left icon-xs me-1"></i> Back
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="row g-6 mb-6">
        <div class="col-sm-6 col-md-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center mb-2">
                        <div class="avatar me-4">
                            <span class="avatar-initial rounded bg-label-primary">
                                <i class="icon-base ti tabler-wallet icon-lg"></i>
                            </span>
                        </div>
                        <h4 class="mb-0">₦{{ number_format($wallet_balance, 2) }}</h4>
                    </div>
                    <p class="mb-0">Wallet Balance</p>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-md-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center mb-2">
                        <div class="avatar me-4">
                            <span class="avatar-initial rounded bg-label-danger">
                                <i class="icon-base ti tabler-receipt-off icon-lg"></i>
                            </span>
                        </div>
                        <h4 class="mb-0">₦{{ number_format($outstanding_balance, 2) }}</h4>
                    </div>
                    <p class="mb-0">Outstanding Balance</p>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-md-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center mb-2">
                        <div class="avatar me-4">
                            <span class="avatar-initial rounded bg-label-info">
                                <i class="icon-base ti tabler-droplet icon-lg"></i>
                            </span>
                        </div>
                        <h4 class="mb-0">₦{{ number_format($dialysisSession->amount_billed ?? 0, 2) }}</h4>
                    </div>
                    <p class="mb-0">Session Amount</p>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-md-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center mb-2">
                        <div class="avatar me-4">
                            <span class="avatar-initial rounded bg-label-secondary">
                                <i class="icon-base ti tabler-clock icon-lg"></i>
                            </span>
                        </div>
                        <h4 class="mb-0">
                            @if($dialysisSession->started_at && $dialysisSession->ended_at)
                                {{ $dialysisSession->started_at->diffForHumans($dialysisSession->ended_at, true) }}
                            @elseif($dialysisSession->started_at)
                                {{ $dialysisSession->started_at->diffForHumans(null, true) }}
                            @else
                                —
                            @endif
                        </h4>
                    </div>
                    <p class="mb-0">Duration</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Session-scoped tabs (workflow + clinical data) -->
    <livewire:dialysis.session-profile :dialysisSession="$dialysisSession" />
</div>
@endsection
