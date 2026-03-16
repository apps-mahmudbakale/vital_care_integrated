@extends('layouts.app')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <h4 class="fw-bold py-3 mb-4"><span class="text-muted fw-light">App /</span> Consumable Requests</h4>
        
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

    @push('page-script')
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

        function openPrintModal(requestId) {
            window.open(`{{ route('app.consumable-requests.index') }}/${requestId}/print?by_ref=1`, '_blank');
        }
    </script>
    @endpush
@endsection
