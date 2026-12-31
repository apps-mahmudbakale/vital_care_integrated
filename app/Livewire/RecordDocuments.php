<?php

namespace App\Livewire;

use App\Models\PatientDocument;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithFileUploads;

class RecordDocuments extends Component
{
    use WithFileUploads;

    public Model $attachable;

    #[Validate('required|string|max:255')]
    public string $title = '';

    #[Validate('required|string|max:255')]
    public string $document_type = '';

    #[Validate('required|file|max:10240')]
    public $file;

    #[Validate('nullable|string')]
    public ?string $notes = null;

    public function mount(Model $attachable): void
    {
        abort_unless(method_exists($attachable, 'documents') && isset($attachable->patient_id), 404);
        $this->attachable = $attachable;
    }

    public function upload(): void
    {
        $this->validate();

        $path = $this->file->store('patient_docs/' . $this->attachable->getMorphClass() . '_' . $this->attachable->getKey(), 'public');

        PatientDocument::create([
            'patient_id' => $this->attachable->patient_id,
            'title' => $this->title,
            'document_type' => $this->document_type,
            'file_path' => $path,
            'notes' => $this->notes,
            'user_id' => auth()->id(),
            'documentable_type' => $this->attachable->getMorphClass(),
            'documentable_id' => $this->attachable->getKey(),
        ]);

        $this->reset(['title', 'document_type', 'file', 'notes']);
        $this->attachable->unsetRelation('documents');
        session()->flash('success', 'Document uploaded successfully.');
    }

    public function download(int $documentId)
    {
        $document = $this->ownDocument($documentId);

        return Storage::disk('public')->download($document->file_path, $document->title);
    }

    public function delete(int $documentId): void
    {
        $document = $this->ownDocument($documentId);

        if (Storage::disk('public')->exists($document->file_path)) {
            Storage::disk('public')->delete($document->file_path);
        }

        $document->delete();
        $this->attachable->unsetRelation('documents');
        session()->flash('success', 'Document deleted successfully.');
    }

    private function ownDocument(int $documentId): PatientDocument
    {
        return $this->attachable->documents()->whereKey($documentId)->firstOrFail();
    }

    public function render()
    {
        $documents = $this->attachable->documents()->with('user')->get();

        return view('livewire.record-documents', compact('documents'));
    }
}
