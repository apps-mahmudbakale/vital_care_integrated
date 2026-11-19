<?php

namespace App\Livewire\Dialysis;

use App\Models\DialysisConsent;
use App\Models\DialysisSession;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Component;

class Consent extends Component
{
    public DialysisSession $dialysisSession;

    public string $statement = 'I consent to the dialysis treatment planned for this session, including the use of the prescribed access, machines and medications. I understand the nature and purpose of the procedure and have had the opportunity to ask questions.';
    public string $signedBy = '';
    public string $relationship = 'Patient';
    public string $signature = '';

    public function mount(DialysisSession $dialysisSession)
    {
        $this->dialysisSession = $dialysisSession;
        $this->syncSignerName();
    }

    public function updatedRelationship(): void
    {
        $this->syncSignerName();
    }

    private function syncSignerName(): void
    {
        if ($this->relationship === 'Patient') {
            $this->signedBy = $this->dialysisSession->patient?->user?->FullName() ?? '';
        }
    }

    public function saveConsent(): void
    {
        $this->authorize('update-dialysis');

        $this->validate([
            'statement' => ['required', 'string'],
            'signedBy' => ['required', 'string', 'max:255'],
            'relationship' => ['required', 'string', 'max:100'],
            'signature' => ['required', 'string'],
        ]);

        $path = $this->storeSignature($this->signature);

        $this->dialysisSession->consents()->create([
            'branch_id' => $this->dialysisSession->branch_id,
            'user_id' => auth()->id(),
            'statement' => $this->statement,
            'signed_by' => $this->signedBy,
            'relationship' => $this->relationship,
            'signature_path' => $path,
            'signed_at' => now(),
        ]);

        $this->reset(['signature']);
        $this->dispatch('signature-saved');
        $this->dispatch('notify', ['type' => 'success', 'message' => 'Consent recorded.']);
    }

    private function storeSignature(string $dataUrl): string
    {
        if (!preg_match('/^data:image\/(\w+);base64,(.+)$/s', $dataUrl, $matches)) {
            throw new \InvalidArgumentException('A drawn signature is required.');
        }

        $extension = strtolower($matches[1]);
        if (!in_array($extension, ['png', 'jpeg', 'jpg', 'gif'], true)) {
            throw new \InvalidArgumentException('Unsupported signature image type.');
        }

        $binary = base64_decode($matches[2], true);
        if ($binary === false) {
            throw new \InvalidArgumentException('The signature image could not be decoded.');
        }

        $path = 'signatures/' . Str::uuid() . '.' . $extension;
        Storage::disk('public')->put($path, $binary);

        return $path;
    }

    public function deleteConsent(int $consentId): void
    {
        $this->authorize('update-dialysis');

        $consent = $this->dialysisSession->consents()->findOrFail($consentId);

        if ($consent->signature_path) {
            Storage::disk('public')->delete($consent->signature_path);
        }

        $consent->delete();
    }

    public function render()
    {
        return view('livewire.dialysis.consent', [
            'consents' => $this->dialysisSession->consents()
                ->with('user')
                ->latest()
                ->get(),
        ]);
    }
}
