<div>
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Filters</h3>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-3">
                    <div class="mb-3">
                        <label class="form-label">Search</label>
                        <input type="text" class="form-control" placeholder="Subject name or Order Ref" 
                               wire:model.live="search">
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select class="form-control" wire:model.live="status">
                            <option value="">-- All --</option>
                            @foreach($statuses as $s)
                                <option value="{{ $s }}">{{ $s }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="mb-3">
                        <label class="form-label">Category</label>
                        <select class="form-control" wire:model.live="categoryId">
                            <option value="">-- All --</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="mb-3">
                        <label class="form-label">Priority</label>
                        <select class="form-control" wire:model.live="priority">
                            <option value="">-- All --</option>
                            @foreach($priorities as $p)
                                <option value="{{ $p }}">{{ $p }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-3">
                    <div class="mb-3">
                        <label class="form-label">From Date</label>
                        <input type="date" class="form-control" wire:model.live="dateFrom">
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="mb-3">
                        <label class="form-label">To Date</label>
                        <input type="date" class="form-control" wire:model.live="dateTo">
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="mb-3">
                        <label class="form-label">Per Page</label>
                        <select class="form-control" wire:model.live="perPage">
                            <option value="10">10</option>
                            <option value="20">20</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card mt-3">
        <div class="table-responsive">
            <table class="table table-vcenter card-table">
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
                            <td>{{ $order->test->name }}</td>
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
                            <td colspan="8" class="text-center text-muted py-4">
                                No orders found
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer d-flex align-items-center">
            {{ $orders->links() }}
        </div>
    </div>
</div>
