<div>
    <div class="row">
        <div class="col-md-5">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Capture Consent</h5>
                </div>
                <div class="card-body">
                    @if (session()->has('success'))
                        <div class="alert alert-success alert-dismissible" role="alert">
                            {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif
                    @if (session()->has('error'))
                        <div class="alert alert-danger alert-dismissible" role="alert">
                            {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    <form wire:submit.prevent="saveConsent">
                        <div class="mb-3">
                            <label class="form-label" for="relationship">Relationship to Patient</label>
                            <select id="relationship" class="form-control @error('relationship') is-invalid @enderror" wire:model.live="relationship">
                                <option value="Patient">Patient (Self)</option>
                                <option value="Spouse">Spouse</option>
                                <option value="Parent">Parent</option>
                                <option value="Child">Child</option>
                                <option value="Sibling">Sibling</option>
                                <option value="Next of Kin">Next of Kin</option>
                                <option value="Guardian">Guardian</option>
                                <option value="Other">Other</option>
                            </select>
                            @error('relationship') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="signed_by">Full Name of Signatory</label>
                            <input type="text" id="signed_by" class="form-control @error('signed_by') is-invalid @enderror" wire:model="signed_by">
                            @error('signed_by') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Digital Signature</label>
                            <div class="border rounded p-2 bg-light mb-2" style="height: 200px; position: relative;" id="signature-pad-container">
                                <canvas id="signature-pad" class="w-100 h-100" style="touch-action: none; cursor: crosshair;"></canvas>
                                <button type="button" class="btn btn-sm btn-outline-secondary position-absolute top-0 end-0 m-2" id="clear-signature">
                                    <i class="ti tabler-rotate icon-xs"></i> Clear
                                </button>
                            </div>
                            <input type="hidden" wire:model="signature" id="signature-data">
                            @error('signature') <div class="text-danger small">{{ $message }}</div> @enderror
                        </div>

                        <button type="submit" class="btn btn-primary w-100" id="save-consent-btn">
                            <i class="ti tabler-check me-1"></i> Save Consent
                        </button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-md-7">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Stored Consents</h5>
                </div>
                <div class="card-body">
                    @if($consents->count() > 0)
                        <div class="row">
                            @foreach($consents as $consent)
                                <div class="col-md-6 mb-4">
                                    <div class="border rounded p-3 h-100 bg-light">
                                        <div class="d-flex justify-content-between mb-2">
                                            <h6 class="mb-0">{{ $consent->signed_by }}</h6>
                                            <span class="badge bg-label-primary">{{ $consent->relationship }}</span>
                                        </div>
                                        <div class="mb-2 text-center bg-white border rounded">
                                            <img src="{{ Storage::url($consent->signature_path) }}" alt="Signature" class="mw-100" style="max-height: 80px;">
                                        </div>
                                        <div class="text-xs text-muted">
                                            Signed on {{ $consent->signed_at->format('d M Y H:i') }}
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center text-muted py-5">
                            <i class="ti tabler-info-circle icon-xl mb-2"></i>
                            <p>No consent forms captured for this procedure.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        document.addEventListener('livewire:initialized', () => {
            const canvas = document.getElementById('signature-pad');
            const clearBtn = document.getElementById('clear-signature');
            const signatureInput = document.getElementById('signature-data');
            const saveBtn = document.getElementById('save-consent-btn');
            
            if (!canvas) return;

            const ctx = canvas.getContext('2d');
            let isDrawing = false;

            // Set canvas size based on container
            function resizeCanvas() {
                const ratio =  Math.max(window.devicePixelRatio || 1, 1);
                canvas.width = canvas.offsetWidth * ratio;
                canvas.height = canvas.offsetHeight * ratio;
                ctx.scale(ratio, ratio);
                ctx.lineWidth = 2;
                ctx.lineCap = 'round';
                ctx.strokeStyle = '#333';
            }

            window.addEventListener('resize', resizeCanvas);
            resizeCanvas();

            function getPosition(e) {
                const rect = canvas.getBoundingClientRect();
                const clientX = e.touches ? e.touches[0].clientX : e.clientX;
                const clientY = e.touches ? e.touches[0].clientY : e.clientY;
                return {
                    x: clientX - rect.left,
                    y: clientY - rect.top
                };
            }

            function startDrawing(e) {
                isDrawing = true;
                const pos = getPosition(e);
                ctx.beginPath();
                ctx.moveTo(pos.x, pos.y);
            }

            function draw(e) {
                if (!isDrawing) return;
                e.preventDefault();
                const pos = getPosition(e);
                ctx.lineTo(pos.x, pos.y);
                ctx.stroke();
            }

            function stopDrawing() {
                if (isDrawing) {
                    isDrawing = false;
                    // Update the hidden input with base64 data
                    @this.set('signature', canvas.toDataURL('image/png'));
                }
            }

            canvas.addEventListener('mousedown', startDrawing);
            canvas.addEventListener('mousemove', draw);
            canvas.addEventListener('mouseup', stopDrawing);
            canvas.addEventListener('mouseleave', stopDrawing);

            canvas.addEventListener('touchstart', startDrawing);
            canvas.addEventListener('touchmove', draw);
            canvas.addEventListener('touchend', stopDrawing);

            clearBtn.addEventListener('click', () => {
                ctx.clearRect(0, 0, canvas.width, canvas.height);
                @this.set('signature', '');
            });

            Livewire.on('signature-saved', () => {
                ctx.clearRect(0, 0, canvas.width, canvas.height);
            });
        });
    </script>
    @endpush
</div>
