<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
            <tr>
                <th>Date</th>
                <th>Patient</th>
                <th class="text-end">Amount</th>
                <th class="text-end">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($refunds as $refund)
                @php
                    $patient = $refund->patient;
                    $user = $patient?->user;
                    $patientName = trim(($user->firstname ?? '') . ' ' . ($user->lastname ?? ''));
                @endphp
                <tr>
                    <td>{{ $refund->created_at?->format('M d, Y h:i A') }}</td>
                    <td>
                        @if($patient)
                            <a href="{{ route('app.patients.show', $patient) }}" class="text-decoration-none fw-semibold">
                                {{ $patientName ?: 'Unknown Patient' }}
                            </a>
                            <div><small class="text-muted">{{ $patient->hospital_no ?? 'N/A' }}</small></div>
                        @else
                            <span class="text-muted">Unknown Patient</span>
                        @endif
                    </td>
                    <td class="text-end fw-semibold">₦{{ number_format((float) $refund->amount, 2) }}</td>
                    <td class="text-end">
                        @can('approve-refunds')
                        <div class="dropdown">
                            <button type="button"
                                    class="btn btn-sm p-0 border-0 bg-transparent shadow-none"
                                    data-bs-toggle="dropdown"
                                    aria-expanded="false">
                                <i class="icon-base ti tabler-dots-vertical icon-md"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li>
                                    <button type="button"
                                            class="dropdown-item refund-action-btn"
                                            data-action="resolve"
                                            data-url="{{ route('app.billing.refunds.resolve', $refund) }}">
                                        <i class="ti tabler-check me-2"></i>Resolve
                                    </button>
                                </li>
                                <li>
                                    <button type="button"
                                            class="dropdown-item text-danger refund-action-btn"
                                            data-action="decline"
                                            data-url="{{ route('app.billing.refunds.decline', $refund) }}">
                                        <i class="ti tabler-x me-2"></i>Decline
                                    </button>
                                </li>
                            </ul>
                        </div>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="text-center py-5">
                        <i class="ti tabler-receipt-refund fs-1 text-muted"></i>
                        <p class="text-muted mb-0 mt-2">No refund requests pending approval.</p>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @if($refunds instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator && $refunds->hasPages())
        <div class="mt-3">
            {{ $refunds->links() }}
        </div>
    @endif
</div>

<script>
    (function () {
        function boot() {
        const $container = $('#refunds');

        $container.off('click.refunds', '.refund-action-btn').on('click.refunds', '.refund-action-btn', function () {
            const btn = $(this);
            const action = btn.data('action');
            const url = btn.data('url');
            const isResolve = action === 'resolve';

            const run = function () {
                $.ajax({
                    url: url,
                    method: 'POST',
                    data: { _token: '{{ csrf_token() }}' },
                    headers: { 'Accept': 'application/json' },
                    success: function (res) {
                        if (window.notifyFromPayload) {
                            window.notifyFromPayload(res.notify);
                        } else if (res && res.notify && window.toastr) {
                            toastr[res.notify.type || 'success'](res.notify.message || 'Done');
                        }

                        // Refresh the refunds fragment so the resolved row disappears.
                        $.get('{{ route('app.billing.refunds') }}', function (html) {
                            $container.html(html);
                        });
                    },
                    error: function (xhr) {
                        const message = xhr.responseJSON?.notify?.message || xhr.responseJSON?.message || 'Action failed.';
                        if (window.toastr) {
                            toastr.error(message);
                        } else {
                            alert(message);
                        }
                    }
                });
            };

            if (window.Swal) {
                Swal.fire({
                    title: isResolve ? 'Resolve Refund' : 'Decline Refund',
                    text: isResolve
                        ? 'Approve this refund and deduct the amount from the patient wallet?'
                        : 'Decline this refund request?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: isResolve ? 'Resolve' : 'Decline',
                }).then(function (result) {
                    if (result.isConfirmed) run();
                });
            } else if (confirm(isResolve ? 'Resolve this refund?' : 'Decline this refund?')) {
                run();
            }
        });
        }

        // jQuery loads in the layout footer; wait for it on first render,
        // run immediately when this fragment is injected via AJAX.
        if (window.jQuery) {
            boot();
        } else {
            document.addEventListener('DOMContentLoaded', boot);
        }
    })();
</script>
