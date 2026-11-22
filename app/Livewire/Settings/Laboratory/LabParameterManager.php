<?php

namespace App\Livewire\Settings\Laboratory;

use App\Imports\LabParametersImport;
use App\Models\LabParameter;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

class LabParameterManager extends Component
{
    use WithFileUploads, WithPagination;

    protected $paginationTheme = 'bootstrap';

    public $name;
    public string $data_type = LabParameter::DATA_TEXT;
    public $search = '';
    public $editingId = null;
    public $deletingId = null;

    public $excelFile;
    public bool $isImporting = false;

    public array $importSummary = [
        'created' => 0,
        'updated' => 0,
        'failures' => [],
    ];

    protected $rules = [
        'name' => 'required|min:1|max:255|unique:lab_parameters,name',
        'data_type' => 'required|in:text,long_text,number,decimal,date,datetime',
    ];

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function importExcel(): void
    {
        $this->validateOnly('excelFile', [
            'excelFile' => 'required|file|mimes:xlsx,xls,csv|max:10240',
        ]);

        $this->isImporting = true;

        try {
            $import = new LabParametersImport();
            Excel::import($import, $this->excelFile->getRealPath());

            $this->importSummary = [
                'created' => $import->getCreated(),
                'updated' => $import->getUpdated(),
                'failures' => $import->getFailures(),
            ];

            $this->excelFile = null;
            $this->resetPage();

            $this->dispatch('refresh-templates');

            $this->dispatch('notify', [
                'type' => 'success',
                'message' => sprintf(
                    'Lab parameters imported: %d created, %d updated.',
                    $this->importSummary['created'],
                    $this->importSummary['updated'],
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

    public function save()
    {
        $rules = $this->rules;
        if ($this->editingId) {
            $rules['name'] = 'required|min:1|max:255|unique:lab_parameters,name,' . $this->editingId;
        }

        $this->validate($rules);

        if ($this->editingId) {
            LabParameter::find($this->editingId)->update([
                'name' => $this->name,
                'data_type' => $this->data_type,
            ]);
            $this->dispatch('notify', ['type' => 'success', 'message' => 'Parameter updated successfully.']);
        } else {
            LabParameter::create([
                'name' => $this->name,
                'data_type' => $this->data_type,
            ]);
            $this->dispatch('notify', ['type' => 'success', 'message' => 'Parameter created successfully.']);
        }

        $this->dispatch('hide-parameter-modal');
        $this->resetForm();
    }

    public function create()
    {
        $this->resetForm();
        $this->dispatch('show-parameter-modal');
    }

    public function edit($id)
    {
        $parameter = LabParameter::findOrFail($id);
        $this->editingId = $id;
        $this->name = $parameter->name;
        $this->data_type = $parameter->data_type ?: LabParameter::DATA_TEXT;
        $this->dispatch('show-parameter-modal');
    }

    public function confirmDelete($id)
    {
        $this->deletingId = $id;
    }

    public function delete()
    {
        if ($this->deletingId) {
            LabParameter::destroy($this->deletingId);
            $this->deletingId = null;
            $this->dispatch('notify', ['type' => 'success', 'message' => 'Parameter deleted successfully.']);
        }
    }

    public function resetForm()
    {
        $this->name = '';
        $this->data_type = LabParameter::DATA_TEXT;
        $this->editingId = null;
        $this->resetErrorBag();
    }

    public function render()
    {
        $parameters = LabParameter::where('name', 'like', '%' . $this->search . '%')
            ->latest()
            ->paginate(10);

        return view('livewire.settings.laboratory.lab-parameter-manager', [
            'parameters' => $parameters,
            'dataTypes' => LabParameter::DATA_TYPES,
        ]);
    }
}
