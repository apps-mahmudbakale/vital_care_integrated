@auth
@forelse($notifications as $notif)
@php
    $data    = $notif->data;
    $isRead  = !is_null($notif->read_at);
    $icon    = match($data['event'] ?? '') {
        'accepted'  => 'tabler-circle-check text-success',
        'declined'  => 'tabler-circle-x text-danger',
        'started'   => 'tabler-video text-primary',
        'completed' => 'tabler-trophy text-warning',
        'requested' => 'tabler-stethoscope text-info',
        default     => 'tabler-bell text-secondary',
    };
@endphp
<li class="list-group-item list-group-item-action dropdown-notifications-item {{ $isRead ? 'marked-as-read' : '' }}">
    <a href="{{ route('app.notifications.read', $notif->id) }}" class="d-flex text-body text-decoration-none">
        <div class="flex-shrink-0 me-3">
            <div class="avatar">
                <span class="avatar-initial rounded-circle bg-label-{{ $isRead ? 'secondary' : 'primary' }}">
                    <i class="icon-base ti {{ $icon }}"></i>
                </span>
            </div>
        </div>
        <div class="flex-grow-1">
            <h6 class="small mb-1 {{ $isRead ? 'text-muted' : '' }}">{{ $data['subject'] ?? 'Notification' }}</h6>
            <small class="mb-1 d-block text-body">{{ \Illuminate\Support\Str::limit($data['message'] ?? '', 60) }}</small>
            <small class="text-body-secondary">{{ $notif->created_at->diffForHumans() }}</small>
        </div>
        @if(!$isRead)
        <div class="flex-shrink-0 ms-2">
            <span class="badge badge-dot bg-primary"></span>
        </div>
        @endif
    </a>
</li>
@empty
<li class="list-group-item text-center py-4 text-muted">
    <i class="ti tabler-bell-off d-block mb-2" style="font-size:1.5rem;"></i>
    No notifications yet
</li>
@endforelse
@endauth
