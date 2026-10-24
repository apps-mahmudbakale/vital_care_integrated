<div>
    <div class="card">
        <div class="card-header border-bottom d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">RIS Orders</h5>
            <div class="d-flex align-items-center gap-2">
                <input type="text" wire:model.live="search" class="form-control" placeholder="Search subject or order ref...">
                <select wire:model.live="status" class="form-select">
                    <option value="">All Status</option>
                    @foreach($statuses as $s)
                        <option value="{{ $s }}">{{ $s }}</option>
                    @endforeach
                </select>
                <select wire:model.live="priority" class="form-select">
                    <option value="">All Priority</option>
                    @foreach($priorities as $p)
                        <option value="{{ $p }}">{{ $p }}</option>
                    @endforeach
                </select>
            </div>
        </div>

    <div class="card">
        <div class="card-datatable table-responsive">
            <table class="table table-hover border-top">
                <thead>
                    <tr>
                        <th>Order Ref</th>
                        <th>Subject</th>
                        <th>Test</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Radiologist</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders as $order)
                        <tr>
                            <td>
                                <strong>{{ $order->order_ref }}</strong>
                            </td>
                            <td>{{ $order->subject_name }}</td>
                            <td>{{ $order->category?->name ?? $order->test?->category?->name ?? '—' }}</td>
                            <td>
                                <span class="badge bg-{{ $order->priority === 'STAT' ? 'danger' : ($order->priority === 'Urgent' ? 'warning' : 'secondary') }}">
                                    {{ $order->priority }}
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-{{ $order->status === 'Pending' ? 'warning' : ($order->status === 'Assigned' ? 'info' : ($order->status === 'Reported' ? 'primary' : 'success')) }}">
                                    {{ $order->status }}
                                </span>
                            </td>
                            <td>
                                @if($order->radiologistProfile)
                                    {{ $order->radiologistProfile->user->firstname }} {{ $order->radiologistProfile->user->lastname }}
                                @else
                                    <span class="text-muted">--</span>
                                @endif
                            </td>
                            <td>{{ $order->created_at->format('M d, Y') }}</td>
                            <td>
                                <a href="{{ route('app.ris.orders.show', $order) }}" class="btn btn-sm btn-primary">
                                    View
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-5">
                                No orders found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">
            {{ $orders->links() }}
        </div>
    </div>
</div>
