import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

// Reads window.__reverb = { key, host, port, scheme, userId, csrf, authEndpoint, latestUrl }
// injected by layouts/app.blade.php. No-ops for guests or when Reverb is not configured.
(function () {
    const cfg = window.__reverb;
    if (!cfg || !cfg.key || !cfg.userId) return;

    window.Pusher = Pusher;

    window.Echo = new Echo({
        broadcaster: 'reverb',
        key: cfg.key,
        wsHost: cfg.host,
        wsPort: cfg.port,
        wssPort: cfg.port,
        forceTLS: cfg.scheme === 'https',
        enabledTransports: ['ws', 'wss'],
        authEndpoint: cfg.authEndpoint,
        auth: {
            headers: {
                'X-CSRF-TOKEN': cfg.csrf,
                'X-Requested-With': 'XMLHttpRequest',
            },
        },
    });

    function refreshNotifications() {
        fetch(cfg.latestUrl, {
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            credentials: 'same-origin',
        })
            .then(r => (r.ok ? r.json() : null))
            .then(data => {
                if (!data) return;
                const list = document.getElementById('notifications-list');
                if (list) list.innerHTML = data.html;

                const dot = document.getElementById('unread-dot');
                if (dot) dot.classList.toggle('d-none', !(data.count > 0));

                const label = document.getElementById('unread-count');
                if (label) {
                    label.textContent = `${data.count} New`;
                    label.classList.toggle('d-none', !(data.count > 0));
                }
            })
            .catch(() => {});
    }

    function showToast(notification) {
        const info = notification?.data ?? notification ?? {};
        if (typeof Swal === 'undefined') {
            refreshNotifications();
            return;
        }
        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: 'info',
            title: info.subject || 'New notification',
            text: info.message || '',
            showConfirmButton: false,
            timer: 6000,
            timerProgressBar: true,
            didOpen: toast => {
                toast.addEventListener('click', () => {
                    if (info.url) window.location.href = info.url;
                    Swal.close();
                });
            },
        });
    }

    window.Echo.private(`App.Models.User.${cfg.userId}`)
        .notification(notification => {
            showToast(notification);
            refreshNotifications();
        });
})();
