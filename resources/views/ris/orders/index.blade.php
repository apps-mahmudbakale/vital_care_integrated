@extends('layouts.app')

@section('content')
<div class="container-xl">
    <div class="page-header d-print-none">
        <div class="row align-items-center">
            <div class="col">
                <h2 class="page-title">
                    RIS Orders Worklist
                </h2>
            </div>
            <div class="col-auto">
                <a href="{{ route('app.ris.orders.create') }}" class="btn btn-primary">
                    <i class="ti tabler-plus me-1"></i> New Order
                </a>
            </div>
        </div>
    </div>
</div>

<div class="page-wrapper">
    <div class="container-xl">
        <livewire:ris.worklist />
    </div>
</div>
@endsection
