<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <meta name="csrf-token" content="{{ csrf_token() }}"/>
    <title>Consultation Room — {{ config('app.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/img/favicon/favicon.png') }}"/>
    <link rel="stylesheet" href="{{ asset('assets/vendor/fonts/iconify-icons.css') }}"/>
    <link rel="stylesheet" href="{{ asset('assets/vendor/css/core.css') }}"/>
    <link rel="stylesheet" href="{{ asset('assets/css/demo.css') }}"/>
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; height: 100%; background: #0d0d1a; font-family: 'Public Sans', sans-serif; overflow: hidden; }

        /* ── Top bar ── */
        .room-topbar {
            height: 52px; background: #111827;
            border-bottom: 1px solid rgba(255,255,255,.07);
            display: flex; align-items: center; justify-content: space-between;
            padding: 0 1.25rem; position: relative; z-index: 50;
        }
        .brand { font-weight: 700; font-size: .95rem; color: #fff; display: flex; align-items: center; gap: .5rem; }
        #timer { font-size: .82rem; color: #aaa; font-variant-numeric: tabular-nums; }
        #status-pill { font-size: .72rem; }

        /* ── Stage (full-screen local video) ── */
        .stage {
            position: relative;
            width: 100%; height: calc(100vh - 52px - 72px);
            background: #0a0a14; overflow: hidden;
        }
        #local-video {
            width: 100%; height: 100%; object-fit: cover; display: block;
        }
        #local-avatar-stage {
            position: absolute; inset: 0;
            display: flex; align-items: center; justify-content: center;
            background: #12121f;
        }
        .avatar-initials {
            width: 100px; height: 100px; border-radius: 50%;
            background: linear-gradient(135deg, #696cff, #9155fd);
            display: flex; align-items: center; justify-content: center;
            font-size: 2.5rem; font-weight: 700; color: #fff;
        }
        .local-name-tag {
            position: absolute; bottom: 1rem; left: 1rem;
            background: rgba(0,0,0,.65); backdrop-filter: blur(6px);
            padding: .25rem .75rem; border-radius: .4rem;
            font-size: .78rem; color: #fff; display: flex; align-items: center; gap: .4rem;
        }
        #local-mic-badge-stage {
            position: absolute; bottom: 1rem; left: 1rem;
            background: rgba(231,76,60,.85); border-radius: 50%;
            width: 28px; height: 28px; display: none;
            align-items: center; justify-content: center; font-size: .75rem;
        }

        /* ── Remote PiP ── */
        .remote-pip {
            position: absolute; bottom: 1.25rem; right: 1.25rem;
            width: 200px; aspect-ratio: 16/9;
            background: #1e1e3a; border-radius: .65rem; overflow: hidden;
            border: 2px solid rgba(105,108,255,.5);
            box-shadow: 0 8px 32px rgba(0,0,0,.5);
            cursor: move; z-index: 20;
            transition: border-color .3s;
        }
        .remote-pip.speaking { border-color: #696cff; }
        .remote-pip video { width: 100%; height: 100%; object-fit: cover; display: block; }
        .remote-pip .pip-avatar {
            display: flex; align-items: center; justify-content: center;
            height: 100%; background: #2d2d4e;
        }
        .remote-pip .pip-name {
            position: absolute; bottom: .35rem; left: .5rem;
            font-size: .65rem; color: #fff;
            background: rgba(0,0,0,.6); padding: .1rem .4rem; border-radius: .3rem;
        }
        .remote-pip .pip-mic-off {
            position: absolute; top: .35rem; right: .35rem;
            background: rgba(231,76,60,.85); border-radius: 50%;
            width: 20px; height: 20px; display: none;
            align-items: center; justify-content: center; font-size: .6rem;
        }
        #no-remote {
            position: absolute; bottom: 1.25rem; right: 1.25rem;
            background: rgba(255,255,255,.05); border: 1px dashed rgba(255,255,255,.15);
            border-radius: .65rem; width: 200px; aspect-ratio: 16/9;
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            color: #666; font-size: .72rem; gap: .4rem;
        }

        /* ── Controls bar ── */
        .controls-bar {
            height: 72px; background: #111827;
            border-top: 1px solid rgba(255,255,255,.07);
            display: flex; align-items: center; justify-content: center; gap: .65rem;
            padding: 0 1.5rem; position: relative;
        }
        .ctrl-btn {
            width: 46px; height: 46px; border-radius: 50%; border: none;
            cursor: pointer; display: flex; align-items: center; justify-content: center;
            font-size: 1.05rem; transition: all .2s;
            background: rgba(255,255,255,.08); color: #fff;
        }
        .ctrl-btn:hover { background: rgba(255,255,255,.15); transform: scale(1.08); }
        .ctrl-btn.off { background: rgba(231,76,60,.2); color: #e74c3c; }
        .ctrl-btn.recording { background: rgba(231,76,60,.85); color: #fff; }
        .ctrl-btn.end-call { background: #e74c3c; color: #fff; width: 52px; height: 52px; font-size: 1.2rem; }
        .ctrl-btn.end-call:hover { background: #c0392b; }
        .ctrl-label { font-size: .6rem; color: #888; text-align: center; margin-top: .2rem; }
        .ctrl-wrap { display: flex; flex-direction: column; align-items: center; }

        /* ── Patient chart iframe panel (doctor only) ── */
        .chart-panel {
            position: fixed; z-index: 200;
            width: 480px; height: 600px; min-width: 320px; min-height: 260px;
            background: #1a1a2e;
            border: 1px solid rgba(105,108,255,.4);
            border-radius: .85rem;
            box-shadow: 0 20px 60px rgba(0,0,0,.6);
            display: none; flex-direction: column;
            overflow: visible;
            top: 80px; right: 20px;
        }
        .chart-panel.visible { display: flex; }
        .chart-panel-header {
            background: #16213e; padding: .6rem 1rem;
            display: flex; align-items: center; justify-content: space-between;
            cursor: move; user-select: none; flex-shrink: 0;
            border-bottom: 1px solid rgba(255,255,255,.07);
        }
        .chart-panel-header .title { font-size: .82rem; color: #ddd; font-weight: 600; }
        .chart-iframe-wrap {
            flex: 1; position: relative; overflow: hidden;
            border-radius: 0 0 .85rem .85rem;
        }
        .chart-panel iframe {
            width: 100%; height: 100%; border: none; background: #fff;
            display: block;
            pointer-events: auto;
        }
        /* iframe shield — covers iframe during resize/drag so mouse events don't get swallowed */
        .iframe-shield {
            position: absolute; inset: 0; z-index: 10;
            display: none;
        }
        .chart-close {
            background: none; border: none; color: #aaa; cursor: pointer;
            font-size: 1rem; padding: .2rem; line-height: 1;
        }
        .chart-close:hover { color: #fff; }
        /* Custom resize handle in bottom-right corner */
        .resize-handle {
            position: absolute; bottom: 0; right: 0;
            width: 18px; height: 18px; cursor: se-resize; z-index: 20;
            display: flex; align-items: flex-end; justify-content: flex-end;
            padding: 3px;
        }
        .resize-handle svg { opacity: .4; }
        .resize-handle:hover svg { opacity: .9; }

        /* ── Clinical notes panel (doctor only) ── */
        .notes-panel {
            position: fixed; z-index: 200;
            width: 380px; height: 520px;
            background: #1a1a2e;
            border: 1px solid rgba(105,108,255,.4);
            border-radius: .85rem;
            box-shadow: 0 20px 60px rgba(0,0,0,.6);
            display: none; flex-direction: column;
            overflow: hidden;
            top: 80px; left: 20px;
        }
        .notes-panel.visible { display: flex; }
        .notes-panel-header {
            background: #16213e; padding: .6rem 1rem;
            display: flex; align-items: center; justify-content: space-between;
            flex-shrink: 0;
            border-bottom: 1px solid rgba(255,255,255,.07);
        }
        .notes-panel-header .title { font-size: .82rem; color: #ddd; font-weight: 600; }
        .notes-panel-body {
            flex: 1; overflow-y: auto; padding: .75rem 1rem;
            color: #ccc; font-size: .85rem;
        }
        .notes-panel-body .form-control {
            background: rgba(255,255,255,.06); border: 1px solid rgba(255,255,255,.12);
            color: #eee; font-size: .82rem;
        }
        .notes-panel-body .form-control::placeholder { color: #777; }
        .notes-panel-body .btn { font-size: .78rem; }
        .notes-panel-body .border { border-color: rgba(255,255,255,.1) !important; }
        .notes-panel-body .text-muted { color: #888 !important; }

        /* ── End call modal ── */
        .end-modal-overlay {
            position: fixed; inset: 0; background: rgba(0,0,0,.7);
            z-index: 500; display: none; align-items: center; justify-content: center;
        }
        .end-modal-overlay.visible { display: flex; }
        .end-modal {
            background: #1e1e3a; border-radius: 1rem; padding: 2rem;
            width: 360px; text-align: center;
            box-shadow: 0 20px 60px rgba(0,0,0,.5);
        }
        .end-modal .icon { font-size: 3rem; color: #e74c3c; margin-bottom: 1rem; }
        .end-modal h5 { color: #fff; margin-bottom: .5rem; }
        .end-modal p { color: #aaa; font-size: .88rem; margin-bottom: 1.5rem; }
        .end-modal-btns { display: flex; gap: .75rem; justify-content: center; }
        .btn-cancel-end { background: rgba(255,255,255,.08); border: none; color: #ddd; padding: .6rem 1.5rem; border-radius: .5rem; cursor: pointer; }
        .btn-confirm-end { background: #e74c3c; border: none; color: #fff; padding: .6rem 1.5rem; border-radius: .5rem; cursor: pointer; font-weight: 600; }
        .btn-confirm-end:hover { background: #c0392b; }

        @keyframes spin { to { transform: rotate(360deg); } }
    </style>
</head>
<body>

{{-- Top Bar --}}
<div class="room-topbar">
    <div class="brand">
        <i class="ti tabler-video text-primary"></i>
        {{ config('app.name') }}
        <span class="text-muted ms-2" style="font-weight:400;font-size:.78rem;">{{ $consultation->subject }}</span>
    </div>
    <div class="d-flex align-items-center gap-3">
        <span id="timer">00:00</span>
        <span id="status-pill" class="badge bg-label-warning">Connecting...</span>
    </div>
</div>

{{-- Stage --}}
<div class="stage" id="stage">

    {{-- Local video (main, large) --}}
    <video id="local-video" autoplay muted playsinline></video>
    <div id="local-avatar-stage">
        <div class="avatar-initials">{{ strtoupper(substr($participantName,0,1)) }}</div>
    </div>
    <div class="local-name-tag" id="local-name-tag">
        <i class="ti tabler-user" style="font-size:.65rem;"></i>
        {{ $participantName }} (You)
    </div>
    <div id="local-mic-badge-stage">🔇</div>

    {{-- Remote PiP (draggable) --}}
    <div id="no-remote">
        <i class="ti tabler-user-off" style="font-size:1.5rem;"></i>
        Waiting for other participant...
    </div>
    {{-- Remote tiles injected here by JS --}}

</div>

{{-- Controls --}}
<div class="controls-bar">
    <div class="ctrl-wrap">
        <button class="ctrl-btn" id="btn-mic" title="Toggle Mic">
            <i class="ti tabler-microphone" id="mic-icon"></i>
        </button>
        <div class="ctrl-label" id="mic-label">Mic</div>
    </div>
    <div class="ctrl-wrap">
        <button class="ctrl-btn" id="btn-cam" title="Toggle Camera">
            <i class="ti tabler-camera" id="cam-icon"></i>
        </button>
        <div class="ctrl-label" id="cam-label">Camera</div>
    </div>
    <div class="ctrl-wrap">
        <button class="ctrl-btn" id="btn-screen" title="Share Screen">
            <i class="ti tabler-screen-share" id="screen-icon"></i>
        </button>
        <div class="ctrl-label">Screen</div>
    </div>
    @if($role === 'doctor')
    <div class="ctrl-wrap">
        <button class="ctrl-btn" id="btn-record" title="Start Recording" onclick="toggleRecording()">
            <i class="ti tabler-record-mail" id="record-icon"></i>
        </button>
        <div class="ctrl-label" id="record-label">Record</div>
    </div>
    <div class="ctrl-wrap">
        <button class="ctrl-btn" id="btn-chart" title="View Patient Chart" onclick="toggleChart()">
            <i class="ti tabler-clipboard-list"></i>
        </button>
        <div class="ctrl-label">Chart</div>
    </div>
    <div class="ctrl-wrap">
        <button class="ctrl-btn" id="btn-notes" title="Clinical Notes" onclick="toggleNotes()">
            <i class="ti tabler-notes"></i>
        </button>
        <div class="ctrl-label">Notes</div>
    </div>
    @endif
    <div class="ctrl-wrap">
        <button class="ctrl-btn end-call" id="btn-leave" title="End Call" onclick="showEndModal()">
            <i class="ti tabler-phone-off"></i>
        </button>
        <div class="ctrl-label" style="color:#e74c3c;">{{ $role === 'doctor' ? 'End' : 'Leave' }}</div>
    </div>
</div>

{{-- Patient Chart Panel (doctor only) --}}
@if($role === 'doctor')
<div class="chart-panel" id="chart-panel">
    <div class="chart-panel-header" id="chart-drag-handle">
        <div class="title">
            <i class="ti tabler-user-circle me-2 text-primary"></i>
            {{ $consultation->patient?->user?->firstname }} {{ $consultation->patient?->user?->lastname }}
            <span class="text-muted ms-1" style="font-weight:400;">· {{ $consultation->patient?->hospital_no }}</span>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="/app/patients/{{ $consultation->patient_id }}" target="_blank"
               class="chart-close" title="Open in new tab">
                <i class="ti tabler-external-link"></i>
            </a>
            <button class="chart-close" onclick="toggleChart()" title="Close">
                <i class="ti tabler-x"></i>
            </button>
        </div>
    </div>
    <div class="chart-iframe-wrap">
        <iframe id="chart-iframe"
                src="/app/patients/{{ $consultation->patient_id }}"
                title="Patient Chart"></iframe>
        <div class="iframe-shield" id="iframe-shield"></div>
    </div>
    <div class="resize-handle" id="resize-handle">
        <svg width="10" height="10" viewBox="0 0 10 10" fill="none">
            <path d="M9 1L1 9M9 5L5 9M9 9" stroke="white" stroke-width="1.5" stroke-linecap="round"/>
        </svg>
    </div>
</div>
@endif

{{-- Clinical Notes Panel (doctor only) --}}
@if($role === 'doctor')
<div class="notes-panel" id="notes-panel">
    <div class="notes-panel-header">
        <div class="title">
            <i class="ti tabler-notes me-2 text-primary"></i>Clinical Notes
        </div>
        <button class="chart-close" onclick="toggleNotes()" title="Close">
            <i class="ti tabler-x"></i>
        </button>
    </div>
    <div class="notes-panel-body">
        <livewire:clinical-notes :noteable="$consultation" :key="'room-notes-'.$consultation->id" />
    </div>
</div>
@endif

{{-- End Call Modal --}}
<div class="end-modal-overlay" id="end-modal-overlay">
    <div class="end-modal">
        <div class="icon"><i class="ti tabler-phone-off"></i></div>
        @if($role === 'doctor')
        <h5>End Consultation?</h5>
        <p>This will mark the consultation as <strong style="color:#28c76f;">completed</strong> and notify the patient.</p>
        @else
        <h5>Leave Consultation?</h5>
        <p>You will leave the room. The doctor may still be in the session.</p>
        @endif
        <div class="end-modal-btns">
            <button class="btn-cancel-end" onclick="hideEndModal()">Cancel</button>
            <button class="btn-confirm-end" id="btn-confirm-end" onclick="confirmEnd()">
                {{ $role === 'doctor' ? 'End & Complete' : 'Leave' }}
            </button>
        </div>
    </div>
</div>

<script src="https://sdk.videosdk.live/js-sdk/0.1.6/videosdk.js"></script>
<script>
const MEETING_ID       = @json($consultation->meeting_id);
const TOKEN            = @json($consultation->meeting_token);
const PARTICIPANT      = @json($participantName);
const ROLE             = @json($role);
const BACK_URL         = @json($role === 'doctor' ? '/app/online-consultations/'.$consultation->id : route('patient.consultations'));
const RECORD_START_URL = @json($role === 'doctor' ? route('app.online-consultations.recording.start', $consultation->id) : null);
const RECORD_STOP_URL  = @json($role === 'doctor' ? route('app.online-consultations.recording.stop', $consultation->id) : null);
const COMPLETE_URL     = @json($role === 'doctor' ? route('app.online-consultations.complete', $consultation->id) : null);
const CSRF             = document.querySelector('meta[name="csrf-token"]').content;

let meeting, micOn = true, camOn = true, screenSharing = false;
let timerSec = 0, timerInterval;
let isRecording = false;

// ── Timer ──────────────────────────────────────────────────────────────────
function startTimer() {
    timerInterval = setInterval(() => {
        timerSec++;
        const m = String(Math.floor(timerSec / 60)).padStart(2,'0');
        const s = String(timerSec % 60).padStart(2,'0');
        document.getElementById('timer').textContent = m + ':' + s;
    }, 1000);
}

function setStatus(msg, type = 'warning') {
    document.getElementById('status-pill').textContent = msg;
    document.getElementById('status-pill').className = `badge bg-label-${type}`;
}

// ── Remote PiP ─────────────────────────────────────────────────────────────
function createRemotePip(participant) {
    const existingId = 'pip-' + participant.id;
    if (document.getElementById(existingId)) return;

    document.getElementById('no-remote').style.display = 'none';

    const pip = document.createElement('div');
    pip.className = 'remote-pip';
    pip.id = existingId;

    const initial = (participant.displayName || 'P').charAt(0).toUpperCase();
    pip.innerHTML = `
        <video id="vid-${participant.id}" autoplay playsinline style="display:none;"></video>
        <div class="pip-avatar" id="pip-avatar-${participant.id}">
            <span style="font-size:1.8rem;">${initial}</span>
        </div>
        <div class="pip-name">${participant.displayName || 'Participant'}</div>
        <div class="pip-mic-off" id="pip-mic-${participant.id}">🔇</div>`;

    document.getElementById('stage').appendChild(pip);
    makeDraggable(pip);

    participant.on('stream-enabled', stream => {
        if (stream.kind === 'video') {
            const vid = document.getElementById('vid-' + participant.id);
            vid.srcObject = new MediaStream([stream.track]);
            vid.style.display = 'block';
            document.getElementById('pip-avatar-' + participant.id).style.display = 'none';
        }
        if (stream.kind === 'audio') {
            const audio = new Audio();
            audio.srcObject = new MediaStream([stream.track]);
            audio.play().catch(() => {});
            const badge = document.getElementById('pip-mic-' + participant.id);
            if (badge) badge.style.display = 'none';
        }
    });

    participant.on('stream-disabled', stream => {
        if (stream.kind === 'video') {
            const vid = document.getElementById('vid-' + participant.id);
            vid.srcObject = null; vid.style.display = 'none';
            document.getElementById('pip-avatar-' + participant.id).style.display = 'flex';
        }
        if (stream.kind === 'audio') {
            const badge = document.getElementById('pip-mic-' + participant.id);
            if (badge) badge.style.display = 'flex';
        }
    });
}

// ── Draggable helper ───────────────────────────────────────────────────────
function makeDraggable(el) {
    let ox = 0, oy = 0, sx = 0, sy = 0;
    el.addEventListener('mousedown', e => {
        e.preventDefault();
        sx = e.clientX; sy = e.clientY;
        ox = el.offsetLeft; oy = el.offsetTop;
        document.onmousemove = ev => {
            const dx = ev.clientX - sx, dy = ev.clientY - sy;
            el.style.right = 'auto'; el.style.bottom = 'auto';
            el.style.left = Math.max(0, ox + dx) + 'px';
            el.style.top  = Math.max(0, oy + dy) + 'px';
        };
        document.onmouseup = () => { document.onmousemove = null; document.onmouseup = null; };
    });
}

// ── Chart panel toggle + drag ──────────────────────────────────────────────
function toggleChart() {
    const panel = document.getElementById('chart-panel');
    panel.classList.toggle('visible');
}

// ── Notes panel toggle ─────────────────────────────────────────────────────
function toggleNotes() {
    const panel = document.getElementById('notes-panel');
    if (panel) panel.classList.toggle('visible');
}

(function initChartDrag() {
    const panel  = document.getElementById('chart-panel');
    if (!panel) return;
    const handle  = document.getElementById('chart-drag-handle');
    const resizer = document.getElementById('resize-handle');
    const shield  = document.getElementById('iframe-shield');

    // ── Drag ──
    handle.addEventListener('mousedown', e => {
        e.preventDefault();
        const startX = e.clientX, startY = e.clientY;
        const startL = panel.offsetLeft, startT = panel.offsetTop;
        shield.style.display = 'block';

        function onMove(ev) {
            panel.style.right = 'auto'; panel.style.bottom = 'auto';
            panel.style.left = Math.max(0, startL + ev.clientX - startX) + 'px';
            panel.style.top  = Math.max(0, startT + ev.clientY - startY) + 'px';
        }
        function onUp() {
            shield.style.display = 'none';
            document.removeEventListener('mousemove', onMove);
            document.removeEventListener('mouseup', onUp);
        }
        document.addEventListener('mousemove', onMove);
        document.addEventListener('mouseup', onUp);
    });

    // ── Resize ──
    resizer.addEventListener('mousedown', e => {
        e.preventDefault();
        e.stopPropagation();
        const startX = e.clientX, startY = e.clientY;
        const startW = panel.offsetWidth, startH = panel.offsetHeight;
        shield.style.display = 'block';

        function onMove(ev) {
            const newW = Math.max(320, startW + ev.clientX - startX);
            const newH = Math.max(260, startH + ev.clientY - startY);
            panel.style.width  = newW + 'px';
            panel.style.height = newH + 'px';
        }
        function onUp() {
            shield.style.display = 'none';
            document.removeEventListener('mousemove', onMove);
            document.removeEventListener('mouseup', onUp);
        }
        document.addEventListener('mousemove', onMove);
        document.addEventListener('mouseup', onUp);
    });
})();

// ── End call modal ─────────────────────────────────────────────────────────
function showEndModal() { document.getElementById('end-modal-overlay').classList.add('visible'); }
function hideEndModal() { document.getElementById('end-modal-overlay').classList.remove('visible'); }

async function confirmEnd() {
    const btn = document.getElementById('btn-confirm-end');
    btn.disabled = true;
    btn.innerHTML = '<i class="ti tabler-loader-2" style="animation:spin 1s linear infinite;"></i> Please wait...';

    clearInterval(timerInterval);

    if (ROLE === 'doctor' && COMPLETE_URL) {
        try {
            await fetch(COMPLETE_URL, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
            });
        } catch (e) { console.warn('complete failed:', e); }
    }

    if (meeting) { try { meeting.leave(); } catch(e) {} }
    window.location.href = BACK_URL;
}

// ── Recording ──────────────────────────────────────────────────────────────
async function toggleRecording() {
    const btn  = document.getElementById('btn-record');
    const icon = document.getElementById('record-icon');
    const lbl  = document.getElementById('record-label');
    btn.disabled = true;

    try {
        const res  = await fetch(isRecording ? RECORD_STOP_URL : RECORD_START_URL, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
        });
        if (res.ok) {
            isRecording = !isRecording;
            btn.classList.toggle('recording', isRecording);
            icon.className = isRecording ? 'ti tabler-player-stop' : 'ti tabler-record-mail';
            lbl.textContent = isRecording ? '● REC' : 'Record';
            setStatus(isRecording ? '🔴 Recording' : 'Recording stopped', isRecording ? 'danger' : 'success');
        }
    } catch(e) { alert('Recording error: ' + e.message); }
    finally { btn.disabled = false; }
}

// ── VideoSDK ───────────────────────────────────────────────────────────────
async function startMeeting() {
    setStatus('Connecting...', 'warning');
    VideoSDK.config(TOKEN);

    meeting = VideoSDK.initMeeting({
        meetingId: MEETING_ID,
        name: PARTICIPANT,
        micEnabled: true,
        webcamEnabled: true,
        multistream: false,
    });

    meeting.on('meeting-joined', () => {
        setStatus('Connected', 'success');
        startTimer();

        meeting.localParticipant.on('stream-enabled', stream => {
            if (stream.kind === 'video') {
                const vid = document.getElementById('local-video');
                vid.srcObject = new MediaStream([stream.track]);
                document.getElementById('local-avatar-stage').style.display = 'none';
            }
        });

        meeting.localParticipant.on('stream-disabled', stream => {
            if (stream.kind === 'video') {
                document.getElementById('local-video').srcObject = null;
                document.getElementById('local-avatar-stage').style.display = 'flex';
            }
        });
    });

    meeting.on('meeting-left', () => {
        clearInterval(timerInterval);
        window.location.href = BACK_URL;
    });

    meeting.on('participant-joined', p => {
        setStatus('Participant joined', 'success');
        createRemotePip(p);
    });

    meeting.on('participant-left', p => {
        const pip = document.getElementById('pip-' + p.id);
        if (pip) pip.remove();
        if (!document.querySelector('.remote-pip')) {
            document.getElementById('no-remote').style.display = 'flex';
        }
        setStatus('Participant left', 'warning');
    });

    meeting.on('error', d => {
        setStatus('Error: ' + (d?.message || 'Unknown'), 'danger');
        console.error('VideoSDK error', d);
    });

    meeting.join();
}

// ── Controls ───────────────────────────────────────────────────────────────
document.getElementById('btn-mic').addEventListener('click', () => {
    micOn ? meeting.muteMic() : meeting.unmuteMic();
    micOn = !micOn;
    document.getElementById('btn-mic').classList.toggle('off', !micOn);
    document.getElementById('mic-icon').className = micOn ? 'ti tabler-microphone' : 'ti tabler-microphone-off';
    document.getElementById('mic-label').textContent = micOn ? 'Mic' : 'Muted';
    document.getElementById('local-mic-badge-stage').style.display = micOn ? 'none' : 'flex';
});

document.getElementById('btn-cam').addEventListener('click', () => {
    camOn ? meeting.disableWebcam() : meeting.enableWebcam();
    camOn = !camOn;
    document.getElementById('btn-cam').classList.toggle('off', !camOn);
    document.getElementById('cam-icon').className = camOn ? 'ti tabler-camera' : 'ti tabler-camera-off';
    document.getElementById('cam-label').textContent = camOn ? 'Camera' : 'Off';
});

document.getElementById('btn-screen').addEventListener('click', () => {
    if (!screenSharing) {
        meeting.enableScreenShare();
        screenSharing = true;
        document.getElementById('btn-screen').classList.add('off');
        document.getElementById('screen-icon').className = 'ti tabler-screen-share-off';
    } else {
        meeting.disableScreenShare();
        screenSharing = false;
        document.getElementById('btn-screen').classList.remove('off');
        document.getElementById('screen-icon').className = 'ti tabler-screen-share';
    }
});

// Keyboard shortcut: Escape closes end modal
document.addEventListener('keydown', e => {
    if (e.key === 'Escape') hideEndModal();
});

startMeeting();
</script>
</body>
</html>
