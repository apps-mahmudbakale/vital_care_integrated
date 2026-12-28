{{--
    Patient photo capture — webcam snapshot or file upload.
    Usage: @include('patients._photo-capture', ['patient' => $patient ?? null])
    Requires the surrounding <form> to have enctype="multipart/form-data".
--}}
@php $pcId = 'photo-capture-' . uniqid(); @endphp
<div class="{{ $pcCol ?? 'col-md-4' }}">
    <label class="form-label">Patient Photo</label>
    <div class="d-flex align-items-center gap-3">
        <div class="position-relative flex-shrink-0">
            <img id="{{ $pcId }}-preview"
                 src="{{ ($patient ?? null)?->photo_url ?? asset('assets/img/avatars/1.png') }}"
                 alt="Patient photo"
                 class="rounded-circle border"
                 style="width: 72px; height: 72px; object-fit: cover;">
        </div>
        <div class="d-flex flex-column gap-2">
            <button type="button" class="btn btn-sm btn-label-primary" id="{{ $pcId }}-webcam-btn">
                <i class="ti tabler-webcam me-1"></i> Capture Photo
            </button>
            <label class="btn btn-sm btn-label-secondary mb-0">
                <i class="ti tabler-upload me-1"></i> Upload
                <input type="file" id="{{ $pcId }}-file" name="photo" accept="image/*" class="d-none">
            </label>
        </div>
    </div>
    <small class="text-muted">JPG or PNG, max 5MB.</small>
    @error('photo')
        <div class="text-danger">{{ $message }}</div>
    @enderror
</div>

<div class="modal fade" id="{{ $pcId }}-modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Capture Patient Photo</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center">
                <video id="{{ $pcId }}-video" autoplay playsinline muted
                       class="w-100 rounded border" style="max-height: 320px; background: #000;"></video>
                <canvas id="{{ $pcId }}-canvas" class="d-none"></canvas>
                <div id="{{ $pcId }}-cam-error" class="alert alert-danger mt-3 d-none mb-0"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="{{ $pcId }}-capture-btn">
                    <i class="ti tabler-camera me-1"></i> Capture
                </button>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    const video = document.getElementById('{{ $pcId }}-video');
    const canvas = document.getElementById('{{ $pcId }}-canvas');
    const preview = document.getElementById('{{ $pcId }}-preview');
    const fileInput = document.getElementById('{{ $pcId }}-file');
    const modalEl = document.getElementById('{{ $pcId }}-modal');
    const camError = document.getElementById('{{ $pcId }}-cam-error');
    let stream = null;

    function stopStream() {
        if (stream) {
            stream.getTracks().forEach(t => t.stop());
            stream = null;
        }
    }

    fileInput.addEventListener('change', function () {
        if (this.files && this.files[0]) {
            preview.src = URL.createObjectURL(this.files[0]);
        }
    });

    document.getElementById('{{ $pcId }}-webcam-btn').addEventListener('click', function () {
        camError.classList.add('d-none');
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            camError.textContent = window.isSecureContext === false
                ? 'Camera access requires a secure (HTTPS) connection. Open the site via https:// or use "Upload" instead.'
                : 'This browser does not support camera capture. Please upload a photo instead.';
            camError.classList.remove('d-none');
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
            return;
        }
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    });

    modalEl.addEventListener('shown.bs.modal', function () {
        navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' }, audio: false })
            .then(function (s) {
                stream = s;
                video.srcObject = s;
            })
            .catch(function () {
                camError.textContent = 'Camera unavailable or permission denied. Please upload a photo instead.';
                camError.classList.remove('d-none');
            });
    });

    modalEl.addEventListener('hidden.bs.modal', stopStream);

    document.getElementById('{{ $pcId }}-capture-btn').addEventListener('click', function () {
        if (!stream || !video.videoWidth) {
            camError.textContent = 'Camera is not ready yet. Please wait or upload a photo instead.';
            camError.classList.remove('d-none');
            return;
        }
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        canvas.getContext('2d').drawImage(video, 0, 0);
        canvas.toBlob(function (blob) {
            if (!blob) return;
            const file = new File([blob], 'patient-photo.jpg', { type: 'image/jpeg' });
            const dt = new DataTransfer();
            dt.items.add(file);
            fileInput.files = dt.files;
            preview.src = URL.createObjectURL(blob);
            bootstrap.Modal.getInstance(modalEl).hide();
        }, 'image/jpeg', 0.92);
    });
})();
</script>
