<?php

namespace App\Livewire;

use App\Models\Patient;
use App\Models\PatientDocument;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\Attributes\Validate;

class PatientDocuments extends Component
{
    use WithFileUploads;

    public Patient $patient;
    
    #[Validate('required|string|max:255')]
    public $title;
    
    #[Validate('required|string|max:255')]
    public $document_type;
    
    #[Validate('required|file|max:10240')] // 10MB max
    public $file;
    
    #[Validate('nullable|string')]
    public $notes;

    public function mount(Patient $patient)
    {
        $this->patient = $patient;
    }

    public function save()
    {
        $this->validate();

        $path = $this->file->store('patient_docs', 'public');

        PatientDocument::create([
            'patient_id' => $this->patient->id,
            'title' => $this->title,
            'document_type' => $this->document_type,
            'file_path' => $path,
            'notes' => $this->notes,
            'user_id' => auth()->id(),
        ]);

        $this->reset(['title', 'document_type', 'file', 'notes']);
        session()->flash('success', 'Document uploaded successfully.');
    }

    public function delete($id)
    {
        $document = PatientDocument::findOrFail($id);
        
        // Ensure user belongs to same tenant/has permission if applicable
        // For now, basic check
        if ($document->patient_id !== $this->patient->id) {
            abort(403);
        }

        if (Storage::disk('public')->exists($document->file_path)) {
            Storage::disk('public')->delete($document->file_path);
        }

        $document->delete();
        session()->flash('success', 'Document deleted successfully.');
    }

    public function render()
    {
        $documents = $this->patient->documents()->with('user')->latest()->get();
        return view('livewire.patient-documents', compact('documents'));
    }
}
