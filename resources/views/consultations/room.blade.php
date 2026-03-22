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
        body { background: #1e1e2e; min-height: 100vh; }

        /* Top bar */
        .room-topbar {
            background: #16213e;
            border-bottom: 1px solid rgba(255,255,255,.08);
            padding: .75rem 1.5rem;
            display: flex; align-items: center; justify-content: space-between;
            position: sticky; top: 0; z-index: 100;
        }
        .room-topbar .brand { font-weight: 700; font-size: 1rem; color: #fff; }
        .room-topbar .meta  { font-size: .78rem; color: #aaa; }

        /* Main layout */
        .room-layout { display: flex; height: calc(100vh - 57px); overflow: hidden; }

        /* Video area */
        .video-area {
            flex: 1; display: flex; flex-direction: column;
            background: #12121f; overflow: hidden;
        }
        .video-grid {
            flex: 1; display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: .75rem; padding: 1rem; overflow-y: auto; align-content: start;
        }
        .video-tile {
            background: #1e1e3a; border-radius: .75rem; overflow: hidden;
            position: relative; aspect-ratio: 16/9;
            border: 2px solid transparent; transition: border-color .3s;
        }
        .video-tile.speaking { border-color: #696cff; }
        .video-tile video { width: 100%; height: 100%; object-fit: cover; display: block; }
        .video-tile .avatar-placeholder {
            display: flex; align-items: center; justify-content: center;
            height: 100%; font-size: 3rem; background: #2d2d4e;
        }
        .video-tile .name-tag {
            position: absolute; bottom: .6rem; left: .75rem;
            background: rgba(0,0,0,.7); backdrop-filter: blur(4px);
            padding: .2rem .65rem; border-radius: .4rem;
            font-size: .75rem; color: #fff; display: flex; align-items: center; gap: .4rem;
        }
        .video-tile .mic-off-badge {
            position: absolute; top: .5rem; right: .5rem;
            background: rgba(231,76,60,.85); border-radius: 50%;
            width: 26px; height: 26px; display: none;
            align-items: center; justify-content: center; font-size: .7rem;
        }

        /* Controls bar */
        .controls-bar {
            background: #16213e; border-top: 1px solid rgba(255,255,255,.08);
            padding: .85rem 1.5rem;
            display: flex; align-items: center; justify-content: center; gap: .75rem;
            flex-shrink: 0;
        }
        .ctrl-btn {
            width: 48px; height: 48px; border-radius: 50%; border: none;
            cursor: pointer; display: flex; align-items: center; justify-content: center;
            font-size: 1.1rem; transition: all .2s; background: #2d3561; color: #fff;
        }
        .ctrl-btn:hover { transform: scale(1.08); }
        .ctrl-btn.muted { background: #3a3a5c; opacity: .55; }
        .ctrl-btn.danger { background: #e74c3c; }
        .ctrl-btn.danger:hover { background: #c0392b; }

        /* Sidebar */
        .room-sidebar {
            width: 300px; background: #1a1a2e;
            border-left: 1px solid rgba(255,255,255,.08);
            display: flex; flex-direction: column; flex-shrink: 0;
        }
        .sidebar-tabs {
            display: flex; border-bottom: 1px solid rgba(255,255,255,.08);
        }
        .sidebar-tab {
            flex: 1; padding: .65rem; text-align: center; cursor: pointer;
            font-size: .82rem; color: #aaa; border-bottom: 2px solid transparent;
            transition: all .2s;
        }
        .sidebar-tab.active { color: #696cff; border-bottom-color: #696cff; }
        .sidebar-body { flex: 1; overflow-y: auto; padding: 1rem; }

        /* Info panel */
        .info-row { margin-bottom: .85rem; }
        .info-label { font-size: .72rem; color: #888; text-transform: uppercase; letter-spacing: .5px; margin-bottom: .2rem; }
        .info-value { font-size: .88rem; color: #ddd; }

        /* Status bar */
        #status-bar {
            text-align: center; padding: .3rem;
            font-size: .75rem; background: #0d1b2a; color: #aaa; flex-shrink: 0;
        }

        /* Timer */
        #timer { font-size: .82rem; color: #aaa; font-variant-numeric: tabular-nums; }

        @media (max-width: 768px) {
            .room-sidebar { display: none; }
            .room-layout { flex-direction: column; }
        }
    </style>
</head>
<body>

{{-- Top Bar --}}
<div class="room-topbar">
    <div>
        <div class="brand">
            <i class="ti tabler-video me-2 text-primary"></i>{{ config('app.name') }}
        </div>
        <div class="meta">{{ $consultation->subject }}</div>
    </div>
    <div class="d-flex align-items-center gap-3">
        <span id="timer">00:00</span>
        <span id="status-pill" class="badge bg-label-warning">Connecting...</span>
        <a href="{{ $role === 'doctor' ? '/app/online-consultations/'.$consultation->id : route('patient.consultations') }}"
           class="btn btn-sm btn-outline-secondary">
            <i class="ti tabler-arrow-left me-1"></i> Back
        </a>
    </div>
</div>

<div class="room-layout">

    {{-- Video Area --}}
    <div class="video-area">
        <div id="status-bar">Initialising room...</div>

        <div id="video-grid" class="video-grid">
            {{-- Local tile --}}
            <div class="video-tile" id="local-tile">
                <video id="local-video" autoplay muted playsinline style="display:none;"></video>
                <div class="avatar-placeholder" id="local-avatar">
                    <span style="font-size:2.5rem;">{{ strtoupper(substr($participantName,0,1)) }}</span>
                </div>
                <div class="name-tag">
                    <i class="ti tabler-user" style="font-size:.7rem;"></i>
                    {{ $participantName }} (You)
                </div>
                <div class="mic-off-badge" id="local-mic-badge">🔇</div>
            </div>
        </div>

        {{-- Controls --}}
        <div class="controls-bar">
            <button class="ctrl-btn" id="btn-mic" title="Toggle Mic">
                <i class="ti tabler-microphone"></i>
            </button>
            <button class="ctrl-btn" id="btn-cam" title="Toggle Camera">
                <i class="ti tabler-camera"></i>
            </button>
            <button class="ctrl-btn" id="btn-screen" title="Share Screen">
                <i class="ti tabler-screen-share"></i>
            </button>
            <button class="ctrl-btn" id="btn-record" title="Start Recording" onclick="toggleRecording()"
                    @if($role !== 'doctor') style="display:none" @endif>
                <i class="ti tabler-record-mail" id="record-icon"></i>
            </button>
            <button class="ctrl-btn danger" id="btn-leave" title="End Call">
                <i class="ti tabler-phone-off"></i>
            </button>
        </div>
    </div>

    {{-- Sidebar --}}
    <div class="room-sidebar">
        <div class="sidebar-tabs">
            <div class="sidebar-tab active" onclick="switchTab('info')">Info</div>
            <div class="sidebar-tab" onclick="switchTab('participants')">Participants</div>
        </div>

        <div class="sidebar-body">
            {{-- Info Tab --}}
            <div id="tab-info">
                <div class="info-row">
                    <div class="info-label">Subject</div>
                    <div class="info-value">{{ $consultation->subject }}</div>
                </div>
                <div class="info-row">
                    <div class="info-label">Type</div>
                    <div class="info-value">
                        @if($consultation->consultation_type === 'instant')
                            <span class="badge bg-label-warning">⚡ Instant</span>
                        @else
                            <span class="badge bg-label-primary">📅 Scheduled</span>
                        @endif
                    </div>
                </div>
                @if($role === 'doctor')
                <div class="info-row">
                    <div class="info-label">Patient</div>
                    <div class="info-value">
                        {{ $consultation->patient?->user?->firstname }} {{ $consultation->patient?->user?->lastname }}
                        <div style="font-size:.75rem;color:#888;">{{ $consultation->patient?->hospital_no }}</div>
                    </div>
                </div>
                @else
                <div class="info-row">
                    <div class="info-label">Doctor</div>
                    <div class="info-value">
                        Dr. {{ $consultation->doctor?->firstname }} {{ $consultation->doctor?->lastname }}
                    </div>
                </div>
                @endif
                @if($consultation->specialty)
                <div class="info-row">
                    <div class="info-label">Specialty</div>
                    <div class="info-value">{{ $consultation->specialty->name }}</div>
                </div>
                @endif
                @if($consultation->scheduled_at)
                <div class="info-row">
                    <div class="info-label">Scheduled</div>
                    <div class="info-value">{{ $consultation->scheduled_at->format('d M Y, h:i A') }}</div>
                </div>
                @endif
                <div class="info-row">
                    <div class="info-label">Description</div>
                    <div class="info-value" style="font-size:.82rem;line-height:1.5;">{{ $consultation->description }}</div>
                </div>
                @if($consultation->doctor_notes)
                <div class="info-row">
                    <div class="info-label">Doctor Notes</div>
                    <div class="info-value" style="font-size:.82rem;line-height:1.5;color:#9155fd;">{{ $consultation->doctor_notes }}</div>
                </div>
                @endif
            </div>

            {{-- Participants Tab --}}
            <div id="tab-participants" style="display:none;">
                <div id="participants-list">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <div class="avatar avatar-sm bg-label-primary rounded-circle">
                            <span>{{ strtoupper(substr($participantName,0,1)) }}</span>
                        </div>
                        <div>
                            <div style="font-size:.85rem;">{{ $participantName }} (You)</div>
                            <div style="font-size:.72rem;color:#888;">{{ ucfirst($role) }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

<script src="https://sdk.videosdk.live/js-sdk/0.1.6/videosdk.js"></script>
<script>
const MEETING_ID  = @json($consultation->meeting_id);
const TOKEN       = @json($consultation->meeting_token);
const PARTICIPANT = @json($participantName);
const ROLE        = @json($role);
const BACK_URL    = @json($role === 'doctor' ? '/app/online-consultations/'.$consultation->id : route('patient.consultations'));
const RECORD_START_URL  = @json($role === 'doctor' ? route('app.online-consultations.recording.start', $consultation->id) : null);
const RECORD_STOP_URL   = @json($role === 'doctor' ? route('app.online-consultations.recording.stop', $consultation->id) : null);
const COMPLETE_URL      = @json($role === 'doctor' ? route('app.online-consultations.complete', $consultation->id) : null);
const CSRF_TOKEN  = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

let meeting, micOn = true, camOn = true;
let timerSec = 0, timerInterval;
let isRecording = false;
let isEnding = false; // prevent double-fire

// Tab switching
function switchTab(tab) {
    document.getElementById('tab-info').style.display         = tab === 'info' ? '' : 'none';
    document.getElementById('tab-participants').style.display = tab === 'participants' ? '' : 'none';
    document.querySelectorAll('.sidebar-tab').forEach((el, i) => {
        el.classList.toggle('active', (i === 0 && tab === 'info') || (i === 1 && tab === 'participants'));
    });
}

function setStatus(msg, type = 'warning') {
    document.getElementById('status-bar').textContent = msg;
    const pill = document.getElementById('status-pill');
    pill.textContent = msg;
    pill.className = `badge bg-label-${type}`;
}

function startTimer() {
    timerInterval = setInterval(() => {
        timerSec++;
        const m = String(Math.floor(timerSec / 60)).padStart(2, '0');
        const s = String(timerSec % 60).padStart(2, '0');
        document.getElementById('timer').textContent = m + ':' + s;
    }, 1000);
}

function addParticipantToList(participant) {
    const list = document.getElementById('participants-list');
    if (document.getElementById('pitem-' + participant.id)) return;
    const div = document.createElement('div');
    div.id = 'pitem-' + participant.id;
    div.className = 'd-flex align-items-center gap-2 mb-3';
    div.innerHTML = `
        <div class="avatar avatar-sm bg-label-info rounded-circle">
            <span>${(participant.displayName || 'P').charAt(0).toUpperCase()}</span>
        </div>
        <div>
            <div style="font-size:.85rem;">${participant.displayName || 'Participant'}</div>
            <div style="font-size:.72rem;color:#888;">Remote</div>
        </div>`;
    list.appendChild(div);
}

function createRemoteTile(participant) {
    if (document.getElementById('tile-' + participant.id)) return;

    const tile = document.createElement('div');
    tile.className = 'video-tile';
    tile.id = 'tile-' + participant.id;

    const initial = (participant.displayName || 'P').charAt(0).toUpperCase();
    tile.innerHTML = `
        <video id="vid-${participant.id}" autoplay playsinline style="display:none;"></video>
        <div class="avatar-placeholder" id="avatar-${participant.id}">
            <span style="font-size:2.5rem;">${initial}</span>
        </div>
        <div class="name-tag">
            <i class="ti tabler-user" style="font-size:.7rem;"></i>
            ${participant.displayName || 'Participant'}
        </div>
        <div class="mic-off-badge" id="mic-badge-${participant.id}">🔇</div>`;

    document.getElementById('video-grid').appendChild(tile);

    participant.on('stream-enabled', stream => {
        if (stream.kind === 'video') {
            const vid = document.getElementById('vid-' + participant.id);
            vid.srcObject = new MediaStream([stream.track]);
            vid.style.display = 'block';
            document.getElementById('avatar-' + participant.id).style.display = 'none';
        }
        if (stream.kind === 'audio') {
            // play remote audio
            const audio = new Audio();
            audio.srcObject = new MediaStream([stream.track]);
            audio.play();
            document.getElementById('mic-badge-' + participant.id).style.display = 'none';
        }
    });

    participant.on('stream-disabled', stream => {
        if (stream.kind === 'video') {
            const vid = document.getElementById('vid-' + participant.id);
            vid.srcObject = null;
            vid.style.display = 'none';
            document.getElementById('avatar-' + participant.id).style.display = 'flex';
        }
        if (stream.kind === 'audio') {
            document.getElementById('mic-badge-' + participant.id).style.display = 'flex';
        }
    });
}

async function toggleRecording() {
    if (ROLE !== 'doctor') return;

    const btn  = document.getElementById('btn-record');
    const icon = document.getElementById('record-icon');
    const url  = isRecording ? RECORD_STOP_URL : RECORD_START_URL;

    btn.disabled = true;

    try {
        const res = await fetch(url, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
        });
        const data = await res.json();

        if (res.ok) {
            isRecording = !isRecording;
            btn.classList.toggle('danger', isRecording);
            icon.className = isRecording ? 'ti tabler-player-stop' : 'ti tabler-record-mail';
            btn.title = isRecording ? 'Stop Recording' : 'Start Recording';
            setStatus(isRecording ? '🔴 Recording...' : 'Recording stopped', isRecording ? 'danger' : 'success');
        } else {
            alert(data.error || 'Recording action failed.');
        }
    } catch (e) {
        alert('Network error: ' + e.message);
    } finally {
        btn.disabled = false;
    }
}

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
                vid.style.display = 'block';
                document.getElementById('local-avatar').style.display = 'none';
            }
        });
    });

    meeting.on('meeting-left', () => {
        clearInterval(timerInterval);
        // Redirect happens after endCall() resolves (doctor) or immediately (patient)
        if (!isEnding) {
            window.location.href = BACK_URL;
        }
    });


    meeting.on('participant-joined', participant => {
        setStatus('Participant joined', 'success');
        createRemoteTile(participant);
        addParticipantToList(participant);
    });

    meeting.on('participant-left', participant => {
        const tile = document.getElementById('tile-' + participant.id);
        if (tile) tile.remove();
        const pitem = document.getElementById('pitem-' + participant.id);
        if (pitem) pitem.remove();
        setStatus('Participant left', 'warning');
    });

    meeting.on('error', data => {
        setStatus('Error: ' + (data?.message || 'Unknown'), 'danger');
        console.error('VideoSDK error', data);
    });

    meeting.join();
}

// Controls
document.getElementById('btn-mic').addEventListener('click', () => {
    micOn ? meeting.muteMic() : meeting.unmuteMic();
    micOn = !micOn;
    document.getElementById('btn-mic').classList.toggle('muted', !micOn);
    document.getElementById('local-mic-badge').style.display = micOn ? 'none' : 'flex';
    document.getElementById('btn-mic').querySelector('i').className = micOn ? 'ti tabler-microphone' : 'ti tabler-microphone-off';
});

document.getElementById('btn-cam').addEventListener('click', () => {
    camOn ? meeting.disableWebcam() : meeting.enableWebcam();
    camOn = !camOn;
    document.getElementById('btn-cam').classList.toggle('muted', !camOn);
    document.getElementById('btn-cam').querySelector('i').className = camOn ? 'ti tabler-camera' : 'ti tabler-camera-off';
});

document.getElementById('btn-screen').addEventListener('click', () => {
    meeting.enableScreenShare();
});

document.getElementById('btn-leave').addEventListener('click', async () => {
    const label = ROLE === 'doctor' ? 'End & complete this consultation?' : 'Leave the consultation?';
    if (!confirm(label)) return;

    clearInterval(timerInterval);
    isEnding = true;

    const btn = document.getElementById('btn-leave');
    btn.disabled = true;
    btn.innerHTML = '<i class="ti tabler-loader-2" style="animation:spin 1s linear infinite;"></i>';

    if (ROLE === 'doctor' && COMPLETE_URL) {
        try {
            await fetch(COMPLETE_URL, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            });
        } catch (e) {
            console.warn('Could not mark complete:', e);
        }
    }

    meeting.leave();
    window.location.href = BACK_URL;
});

// Spin animation for loader
const style = document.createElement('style');
style.textContent = '@keyframes spin { to { transform: rotate(360deg); } }';
document.head.appendChild(style);

startMeeting();
</script>
</body>
</html>
