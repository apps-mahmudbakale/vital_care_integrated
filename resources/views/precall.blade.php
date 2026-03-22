<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Ready to Join — {{ config('app.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/img/favicon/favicon.png') }}"/>
    <link rel="stylesheet" href="{{ asset('assets/vendor/fonts/iconify-icons.css') }}"/>
    <link rel="stylesheet" href="{{ asset('assets/vendor/css/core.css') }}"/>
    <link rel="stylesheet" href="{{ asset('assets/css/demo.css') }}"/>
    <style>
        body {
            min-height: 100vh;
            background: #f5f5f9;
            display: flex; flex-direction: column;
            align-items: center; justify-content: center;
            font-family: 'Public Sans', sans-serif;
        }
        [data-bs-theme="dark"] body { background: #1e1e2e; }

        .precall-wrap {
            width: 100%; max-width: 960px;
            padding: 1.5rem;
            display: grid;
            grid-template-columns: 1fr 360px;
            gap: 1.5rem;
            align-items: start;
        }
        @media (max-width: 768px) {
            .precall-wrap { grid-template-columns: 1fr; }
        }

        /* Preview panel */
        .preview-panel { background: #fff; border-radius: 1rem; overflow: hidden; box-shadow: 0 4px 24px rgba(0,0,0,.08); }
        [data-bs-theme="dark"] .preview-panel { background: #2b2c40; }

        .video-preview-box {
            position: relative; background: #1e1e2e;
            aspect-ratio: 16/9; overflow: hidden;
        }
        #preview-video {
            width: 100%; height: 100%; object-fit: cover; display: block;
        }
        .preview-avatar {
            position: absolute; inset: 0;
            display: flex; align-items: center; justify-content: center;
            background: #2d2d4e;
        }
        .preview-avatar .initials {
            width: 80px; height: 80px; border-radius: 50%;
            background: linear-gradient(135deg, #7E2A70, #9e3590);
            display: flex; align-items: center; justify-content: center;
            font-size: 2rem; font-weight: 700; color: #fff;
        }
        .preview-controls {
            display: flex; align-items: center; justify-content: center; gap: .75rem;
            padding: 1rem;
            background: #fff;
            border-top: 1px solid rgba(0,0,0,.06);
        }
        [data-bs-theme="dark"] .preview-controls { background: #2b2c40; border-color: rgba(255,255,255,.06); }

        .ctrl { width: 44px; height: 44px; border-radius: 50%; border: none; cursor: pointer;
            display: flex; align-items: center; justify-content: center; font-size: 1rem;
            transition: all .2s; }
        .ctrl.on  { background: rgba(126,42,112,.12); color: #7E2A70; }
        .ctrl.off { background: rgba(231,76,60,.12); color: #e74c3c; }
        .ctrl:hover { transform: scale(1.08); }

        .device-label { font-size: .72rem; color: #888; text-align: center; margin-top: .25rem; }

        /* Meter */
        .mic-meter-wrap { padding: .5rem 1rem 0; }
        .mic-meter { height: 4px; border-radius: 2px; background: #eee; overflow: hidden; }
        .mic-meter-bar { height: 100%; width: 0%; background: linear-gradient(90deg, #7E2A70, #9e3590); transition: width .1s; border-radius: 2px; }

        /* Info panel */
        .info-panel { background: #fff; border-radius: 1rem; box-shadow: 0 4px 24px rgba(0,0,0,.08); overflow: hidden; }
        [data-bs-theme="dark"] .info-panel { background: #2b2c40; }

        .info-header {
            background: linear-gradient(135deg, #7E2A70 0%, #9e3590 100%);
            padding: 1.5rem; color: #fff;
        }
        .info-header .role-badge {
            display: inline-block; background: rgba(255,255,255,.2);
            border-radius: 2rem; padding: .2rem .75rem; font-size: .75rem;
            margin-bottom: .75rem;
        }
        .info-body { padding: 1.25rem; }

        .detail-row { display: flex; gap: .75rem; align-items: flex-start; margin-bottom: 1rem; }
        .detail-icon { width: 36px; height: 36px; border-radius: .5rem; flex-shrink: 0;
            display: flex; align-items: center; justify-content: center; font-size: 1rem; }
        .detail-text .label { font-size: .7rem; color: #888; text-transform: uppercase; letter-spacing: .4px; }
        .detail-text .value { font-size: .88rem; font-weight: 500; }

        .join-btn {
            width: 100%; padding: .85rem; border: none; border-radius: .75rem; cursor: pointer;
            background: linear-gradient(135deg, #7E2A70, #9e3590);
            color: #fff; font-size: 1rem; font-weight: 600;
            display: flex; align-items: center; justify-content: center; gap: .5rem;
            transition: opacity .2s; margin-top: .5rem;
        }
        .join-btn:hover { opacity: .9; }
        .join-btn:disabled { opacity: .5; cursor: not-allowed; }

        .back-link { display: block; text-align: center; margin-top: .75rem; font-size: .82rem; color: #888; }
        .back-link:hover { color: #7E2A70; }

        /* Device selects */
        .device-select { font-size: .8rem; border-radius: .5rem; }

        /* Status indicator */
        .ready-indicator { display: flex; align-items: center; gap: .5rem; font-size: .8rem; margin-bottom: 1rem; }
        .ready-dot { width: 8px; height: 8px; border-radius: 50%; }
        .ready-dot.green { background: #28c76f; box-shadow: 0 0 0 3px rgba(40,199,111,.2); }
        .ready-dot.red   { background: #e74c3c; box-shadow: 0 0 0 3px rgba(231,76,60,.2); }
        .ready-dot.yellow{ background: #ff9f43; box-shadow: 0 0 0 3px rgba(255,159,67,.2); }

        /* Top nav */
        .precall-nav {
            width: 100%; max-width: 960px; padding: 1rem 1.5rem;
            display: flex; align-items: center; justify-content: space-between;
        }
        .brand { font-weight: 700; font-size: 1rem; color: #7E2A70; display: flex; align-items: center; gap: .5rem; }
    </style>
</head>
<body>

<div class="precall-nav">
    <div class="brand">
        <i class="ti tabler-heartbeat" style="font-size:1.3rem;"></i>
        {{ config('app.name') }}
    </div>
    <span class="text-muted" style="font-size:.82rem;">Pre-call Setup</span>
</div>

<div class="precall-wrap">

    {{-- Left: Camera/Mic Preview --}}
    <div class="preview-panel">
        <div class="video-preview-box">
            <video id="preview-video" autoplay muted playsinline></video>
            <div class="preview-avatar" id="preview-avatar">
                <div class="initials">{{ strtoupper(substr($participantName, 0, 1)) }}</div>
            </div>
        </div>

        {{-- Mic level meter --}}
        <div class="mic-meter-wrap">
            <div style="font-size:.72rem;color:#888;margin-bottom:.3rem;">
                <i class="ti tabler-microphone me-1"></i>Microphone Level
            </div>
            <div class="mic-meter"><div class="mic-meter-bar" id="mic-bar"></div></div>
        </div>

        {{-- Toggle controls --}}
        <div class="preview-controls">
            <div class="text-center">
                <button class="ctrl on" id="btn-cam" title="Toggle Camera">
                    <i class="ti tabler-camera" id="cam-icon"></i>
                </button>
                <div class="device-label" id="cam-label">Camera On</div>
            </div>
            <div class="text-center">
                <button class="ctrl on" id="btn-mic" title="Toggle Mic">
                    <i class="ti tabler-microphone" id="mic-icon"></i>
                </button>
                <div class="device-label" id="mic-label">Mic On</div>
            </div>
        </div>

        {{-- Device selectors --}}
        <div class="p-3 border-top" style="border-color:rgba(0,0,0,.06)!important;">
            <div class="mb-2">
                <label class="form-label" style="font-size:.75rem;">Camera</label>
                <select id="cam-select" class="form-select device-select"></select>
            </div>
            <div>
                <label class="form-label" style="font-size:.75rem;">Microphone</label>
                <select id="mic-select" class="form-select device-select"></select>
            </div>
        </div>
    </div>

    {{-- Right: Info + Join --}}
    <div class="info-panel">
        <div class="info-header">
            <div class="role-badge">
                <i class="ti {{ $role === 'doctor' ? 'tabler-stethoscope' : 'tabler-user' }} me-1"></i>
                {{ ucfirst($role) }}
            </div>
            <h5 class="text-white mb-1 fw-bold">Ready to join?</h5>
            <p class="mb-0" style="opacity:.8;font-size:.85rem;">Check your camera and mic before entering.</p>
        </div>

        <div class="info-body">

            {{-- Ready status --}}
            <div class="ready-indicator" id="ready-status">
                <div class="ready-dot yellow" id="ready-dot"></div>
                <span id="ready-text">Checking devices...</span>
            </div>

            {{-- Consultation details --}}
            <div class="detail-row">
                <div class="detail-icon bg-label-primary">
                    <i class="ti tabler-clipboard-list text-primary"></i>
                </div>
                <div class="detail-text">
                    <div class="label">Subject</div>
                    <div class="value">{{ $consultation->subject }}</div>
                </div>
            </div>

            @if($role === 'patient')
            <div class="detail-row">
                <div class="detail-icon bg-label-info">
                    <i class="ti tabler-user-md text-info"></i>
                </div>
                <div class="detail-text">
                    <div class="label">Doctor</div>
                    <div class="value">Dr. {{ $consultation->doctor?->firstname }} {{ $consultation->doctor?->lastname }}</div>
                </div>
            </div>
            @else
            <div class="detail-row">
                <div class="detail-icon bg-label-info">
                    <i class="ti tabler-user text-info"></i>
                </div>
                <div class="detail-text">
                    <div class="label">Patient</div>
                    <div class="value">{{ $consultation->patient?->user?->firstname }} {{ $consultation->patient?->user?->lastname }}</div>
                    <div style="font-size:.75rem;color:#888;">{{ $consultation->patient?->hospital_no }}</div>
                </div>
            </div>
            @endif

            <div class="detail-row">
                <div class="detail-icon bg-label-{{ $consultation->consultation_type === 'instant' ? 'warning' : 'primary' }}">
                    <i class="ti {{ $consultation->consultation_type === 'instant' ? 'tabler-bolt' : 'tabler-calendar' }}
                       text-{{ $consultation->consultation_type === 'instant' ? 'warning' : 'primary' }}"></i>
                </div>
                <div class="detail-text">
                    <div class="label">Type</div>
                    <div class="value">
                        {{ $consultation->consultation_type === 'instant' ? 'Instant Consultation' : 'Scheduled Consultation' }}
                        @if($consultation->scheduled_at)
                            <div style="font-size:.75rem;color:#888;">{{ $consultation->scheduled_at->format('d M Y, h:i A') }}</div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="detail-row mb-0">
                <div class="detail-icon bg-label-success">
                    <i class="ti tabler-user-circle text-success"></i>
                </div>
                <div class="detail-text">
                    <div class="label">Joining as</div>
                    <div class="value">{{ $participantName }}</div>
                </div>
            </div>

            <hr class="my-3">

            <button class="join-btn" id="join-btn" onclick="joinNow()">
                <i class="ti tabler-video"></i>
                Join Consultation
            </button>

            <a href="{{ $backUrl }}" class="back-link">
                <i class="ti tabler-arrow-left me-1"></i>Go back
            </a>
        </div>
    </div>

</div>

<script>
const JOIN_URL = @json($joinUrl);
let stream = null;
let micOn = true, camOn = true;
let audioContext, analyser, micSource, animFrame;

async function initDevices() {
    try {
        stream = await navigator.mediaDevices.getUserMedia({ video: true, audio: true });

        // Show preview
        const video = document.getElementById('preview-video');
        video.srcObject = stream;
        document.getElementById('preview-avatar').style.display = 'none';

        setReady(true, 'Camera & microphone ready');
        startMicMeter();
        populateDevices();
    } catch (e) {
        setReady(false, 'Could not access camera/mic: ' + e.message);
    }
}

function setReady(ok, msg) {
    const dot  = document.getElementById('ready-dot');
    const text = document.getElementById('ready-text');
    dot.className  = 'ready-dot ' + (ok ? 'green' : 'red');
    text.textContent = msg;
}

function startMicMeter() {
    audioContext = new (window.AudioContext || window.webkitAudioContext)();
    analyser = audioContext.createAnalyser();
    analyser.fftSize = 256;
    micSource = audioContext.createMediaStreamSource(stream);
    micSource.connect(analyser);

    const data = new Uint8Array(analyser.frequencyBinCount);
    const bar  = document.getElementById('mic-bar');

    function tick() {
        analyser.getByteFrequencyData(data);
        const avg = data.reduce((a, b) => a + b, 0) / data.length;
        bar.style.width = Math.min(avg * 2, 100) + '%';
        animFrame = requestAnimationFrame(tick);
    }
    tick();
}

async function populateDevices() {
    const devices = await navigator.mediaDevices.enumerateDevices();
    const camSel  = document.getElementById('cam-select');
    const micSel  = document.getElementById('mic-select');

    devices.forEach(d => {
        const opt = document.createElement('option');
        opt.value = d.deviceId;
        opt.textContent = d.label || d.kind;
        if (d.kind === 'videoinput') camSel.appendChild(opt);
        if (d.kind === 'audioinput') micSel.appendChild(opt);
    });

    camSel.addEventListener('change', switchCamera);
    micSel.addEventListener('change', switchMic);
}

async function switchCamera() {
    const deviceId = document.getElementById('cam-select').value;
    if (!stream) return;
    stream.getVideoTracks().forEach(t => t.stop());
    const newStream = await navigator.mediaDevices.getUserMedia({ video: { deviceId }, audio: false });
    const video = document.getElementById('preview-video');
    video.srcObject = newStream;
    // replace track in main stream
    const [newTrack] = newStream.getVideoTracks();
    const sender = stream.getVideoTracks()[0];
    stream.removeTrack(sender);
    stream.addTrack(newTrack);
}

async function switchMic() {
    const deviceId = document.getElementById('mic-select').value;
    if (!stream) return;
    stream.getAudioTracks().forEach(t => t.stop());
    const newStream = await navigator.mediaDevices.getUserMedia({ video: false, audio: { deviceId } });
    const [newTrack] = newStream.getAudioTracks();
    stream.removeTrack(stream.getAudioTracks()[0]);
    stream.addTrack(newTrack);
    if (audioContext) { audioContext.close(); startMicMeter(); }
}

// Toggle cam
document.getElementById('btn-cam').addEventListener('click', () => {
    camOn = !camOn;
    stream?.getVideoTracks().forEach(t => t.enabled = camOn);
    const btn = document.getElementById('btn-cam');
    btn.className = 'ctrl ' + (camOn ? 'on' : 'off');
    document.getElementById('cam-icon').className  = camOn ? 'ti tabler-camera' : 'ti tabler-camera-off';
    document.getElementById('cam-label').textContent = camOn ? 'Camera On' : 'Camera Off';
    document.getElementById('preview-avatar').style.display = camOn ? 'none' : 'flex';
    if (camOn) document.getElementById('preview-video').srcObject = stream;
});

// Toggle mic
document.getElementById('btn-mic').addEventListener('click', () => {
    micOn = !micOn;
    stream?.getAudioTracks().forEach(t => t.enabled = micOn);
    const btn = document.getElementById('btn-mic');
    btn.className = 'ctrl ' + (micOn ? 'on' : 'off');
    document.getElementById('mic-icon').className  = micOn ? 'ti tabler-microphone' : 'ti tabler-microphone-off';
    document.getElementById('mic-label').textContent = micOn ? 'Mic On' : 'Mic Off';
});

function joinNow() {
    // Stop preview stream before entering room
    if (animFrame) cancelAnimationFrame(animFrame);
    if (audioContext) audioContext.close();
    stream?.getTracks().forEach(t => t.stop());
    window.location.href = JOIN_URL;
}

// Cleanup on unload
window.addEventListener('beforeunload', () => {
    if (animFrame) cancelAnimationFrame(animFrame);
    stream?.getTracks().forEach(t => t.stop());
});

initDevices();
</script>
</body>
</html>
