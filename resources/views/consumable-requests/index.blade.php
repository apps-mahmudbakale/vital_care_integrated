@extends('layouts.app')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <div class="d-flex align-items-center justify-content-between mb-4">
            <h4 class="mb-0"><span class="text-muted fw-light">Consumables /</span> Requests</h4>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('app.dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item active">Consumables</li>
                </ol>
            </nav>
        </div>

        @livewire('consumable-requests')
    </div>

    <!-- Modals -->
    <div class="modal fade" id="fillModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content" id="fillModalContent">
                <div class="modal-body text-center p-5">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="showModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content" id="showModalContent">
                <div class="modal-body text-center p-5">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="cancelModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <form id="cancelRequestForm" method="POST">
                @csrf
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Cancel Consumable Request</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p class="text-muted">The system charge for this request will be voided. If payment was already collected, an automatic refund will be issued.</p>
                        <label class="form-label">Cancellation Reason</label>
                        <textarea name="reason" class="form-control" rows="2" placeholder="Optional reason..."></textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-danger">Cancel Request</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    @push('scripts')
    <script>
        function openFillModal(requestId, billRef) {
            const modal = new bootstrap.Modal(document.getElementById('fillModal'));
            modal.show();
            
            // Load content
            fetch(`{{ route('app.consumable-requests.index') }}/${requestId}/fill?by_ref=1&ref=${billRef}`)
                .then(response => response.text())
                .then(html => {
                    document.getElementById('fillModalContent').innerHTML = html;
                    // Re-initialize scripts if needed
                    const scripts = document.getElementById('fillModalContent').getElementsByTagName('script');
                    for(let i = 0; i < scripts.length; i++) {
                        eval(scripts[i].innerText);
                    }
                });
        }

        function openShowModal(requestId) {
            const modal = new bootstrap.Modal(document.getElementById('showModal'));
            modal.show();
            
            fetch(`{{ route('app.consumable-requests.index') }}/${requestId}?by_ref=1`)
                .then(response => response.text())
                .then(html => {
                    document.getElementById('showModalContent').innerHTML = html;
                });
        }

        function openCancelModal(requestId) {
            document.getElementById('cancelRequestForm').action = `{{ route('app.consumable-requests.index') }}/${requestId}/cancel`;
            new bootstrap.Modal(document.getElementById('cancelModal')).show();
        }
    </script>
    @endpush
@endsection
