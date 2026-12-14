<?php

namespace App\Livewire\Settings\Radiology;

use App\Imports\RadiologyTestsImport;
use App\Models\RadiologyCategory;
use App\Models\RadiologyTest;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

class RadiologyTestManager extends Component
{
    use WithFileUploads, WithPagination;

    protected $paginationTheme = 'bootstrap';

    public $radiology_category_id;
    public $name;
    public $price = 0.00;
    public $description;
    public $template;

    public string $search = '';
    public ?int $editingId = null;
    public ?int $deletingId = null;

    // Import
    public $excelFile;
    public bool $isImporting = false;
    public array $importSummary = [
        'created'            => 0,
        'updated'            => 0,
        'categories_created' => 0,
        'failures'           => [],
    ];

    protected $rules = [
        'radiology_category_id' => 'required|exists:radiology_categories,id',
        'name'        => 'required|min:2|max:255',
        'price'       => 'required|numeric|min:0',
        'description' => 'nullable|string',
        'template'    => 'nullable|string',
    ];

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function save()
    {
        $this->validate();

        if ($this->editingId) {
            $test = RadiologyTest::find($this->editingId);
            $test->update([
                'radiology_category_id' => $this->radiology_category_id,
                'name' => $this->name,
                'price' => $this->price,
                'description' => $this->description,
                'template' => $this->template,
            ]);
            $this->dispatch('notify', ['type' => 'success', 'message' => 'Radiology Test updated successfully.']);
        } else {
            RadiologyTest::create([
                'radiology_category_id' => $this->radiology_category_id,
                'name' => $this->name,
                'price' => $this->price,
                'description' => $this->description,
                'template' => $this->template,
            ]);
            $this->dispatch('notify', ['type' => 'success', 'message' => 'Radiology Test created successfully.']);
        }

        $this->dispatch('hide-test-modal');
        $this->resetForm();
    }

    public function create()
    {
        $this->resetForm();
        $this->dispatch('show-test-modal');
    }

    public function edit($id)
    {
        $test = RadiologyTest::findOrFail($id);
        $this->editingId = $id;
        $this->radiology_category_id = $test->radiology_category_id;
        $this->name = $test->name;
        $this->price = $test->price;
        $this->description = $test->description;
        $this->template = $test->template;
        $this->dispatch('show-test-modal');
    }

    public function confirmDelete($id)
    {
        $this->deletingId = $id;
    }

    public function delete()
    {
        if ($this->deletingId) {
            RadiologyTest::destroy($this->deletingId);
            $this->deletingId = null;
            $this->dispatch('notify', ['type' => 'success', 'message' => 'Radiology Test deleted successfully.']);
        }
    }

    public function cancelEdit()
    {
        $this->resetForm();
    }

    public function resetForm()
    {
        $this->radiology_category_id = null;
        $this->name = '';
        $this->price = 0.00;
        $this->description = '';
        $this->template = '';
        $this->editingId = null;
        $this->resetErrorBag();
    }

    public function importExcel(): void
    {
        $this->validateOnly('excelFile', [
            'excelFile' => 'required|file|mimes:xlsx,xls,csv|max:10240',
        ]);

        $this->isImporting = true;

        try {
            $import = new RadiologyTestsImport();
            Excel::import($import, $this->excelFile->getRealPath());

            $this->importSummary = [
                'created'            => $import->getCreated(),
                'updated'            => $import->getUpdated(),
                'categories_created' => $import->getCategoriesCreated(),
                'failures'           => $import->getFailures(),
            ];

            $this->excelFile = null;
            $this->resetPage();

            $this->dispatch('notify', [
                'type'    => 'success',
                'message' => sprintf(
                    'Radiology tests imported: %d created, %d updated, %d categories created.',
                    $this->importSummary['created'],
                    $this->importSummary['updated'],
                    $this->importSummary['categories_created'],
                ),
            ]);
        } catch (\Throwable $e) {
            report($e);
            $this->dispatch('notify', [
                'type'    => 'error',
                'message' => 'Import failed. Please check the file and try again.',
            ]);
        } finally {
            $this->isImporting = false;
        }
    }

    public function render()
    {
        $tests = RadiologyTest::with('category')
            ->where('name', 'like', '%' . $this->search . '%')
            ->latest()
            ->paginate(10);

        $categories = RadiologyCategory::all();

        return view('livewire.settings.radiology.radiology-test-manager', [
            'tests' => $tests,
            'categories' => $categories
        ]);
    }
}
