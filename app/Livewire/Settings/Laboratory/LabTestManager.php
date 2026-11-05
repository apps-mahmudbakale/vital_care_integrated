<?php

namespace App\Livewire\Settings\Laboratory;

use App\Models\LabTest;
use Livewire\Component;
use Livewire\WithPagination;

class LabTestManager extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public string $search = '';
    public ?int $deletingId = null;

    protected $listeners = ['refresh-tests' => '$refresh'];

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    // Stub kept for backwards-compatibility with any cached Livewire snapshots.
    // The edit form is now loaded via the global AJAX modal.
    public function edit(int $id): void {}

    public function confirmDelete(int $id): void
    {
        $this->deletingId = $id;
    }

    public function delete(): void
    {
        if ($this->deletingId) {
            LabTest::destroy($this->deletingId);
            $this->deletingId = null;
            $this->dispatch('notify', ['type' => 'success', 'message' => 'Lab Test deleted successfully.']);
        }
    }

    public function render()
    {
        $tests = LabTest::with(['category', 'template'])
            ->where('name', 'like', '%' . $this->search . '%')
            ->latest()
            ->paginate(10);

        return view('livewire.settings.laboratory.lab-test-manager', [
            'tests' => $tests,
        ]);
    }
}
