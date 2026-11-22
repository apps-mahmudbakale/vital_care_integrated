<?php

namespace App\Livewire\Settings\Laboratory;

use App\Imports\LabTestsImport;
use App\Models\LabTest;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

class LabTestManager extends Component
{
    use WithFileUploads, WithPagination;

    protected $paginationTheme = 'bootstrap';

    public string $search = '';
    public ?int $deletingId = null;

    public $excelFile;
    public bool $isImporting = false;

    public array $importSummary = [
        'created' => 0,
        'updated' => 0,
        'categories_created' => 0,
        'failures' => [],
    ];

    protected $listeners = ['refresh-tests' => '$refresh'];

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    // Stub kept for backwards-compatibility with any cached Livewire snapshots.
    // The edit form is now loaded via the global AJAX modal.
    public function edit(int $id): void {}

    public function importExcel(): void
    {
        $this->validateOnly('excelFile', [
            'excelFile' => 'required|file|mimes:xlsx,xls,csv|max:10240',
        ]);

        $this->isImporting = true;

        try {
            $import = new LabTestsImport();
            Excel::import($import, $this->excelFile->getRealPath());

            $this->importSummary = [
                'created' => $import->getCreated(),
                'updated' => $import->getUpdated(),
                'categories_created' => $import->getCategoriesCreated(),
                'failures' => $import->getFailures(),
            ];

            $this->excelFile = null;
            $this->resetPage();

            $this->dispatch('refresh-categories');

            $this->dispatch('notify', [
                'type' => 'success',
                'message' => sprintf(
                    'Lab tests imported: %d created, %d updated, %d categories created.',
                    $this->importSummary['created'],
                    $this->importSummary['updated'],
                    $this->importSummary['categories_created'],
                ),
            ]);
        } catch (\Throwable $e) {
            report($e);

            $this->dispatch('notify', [
                'type' => 'error',
                'message' => 'Import failed. Please check the file and try again.',
            ]);
        } finally {
            $this->isImporting = false;
        }
    }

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
