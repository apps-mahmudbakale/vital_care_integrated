<?php

namespace App\Livewire\Settings\Admissions;

use App\Imports\BedsImport;
use App\Models\Bed;
use App\Models\Ward;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

class BedManager extends Component
{
    use WithFileUploads, WithPagination;

    protected $paginationTheme = 'bootstrap';

    public $ward_id;
    public $name;
    public $price;
    public $status = 'available';
    public string $search = '';
    public ?int $editingId = null;
    public ?int $deletingId = null;

    // Import
    public $excelFile;
    public bool $isImporting = false;
    public array $importSummary = ['created' => 0, 'updated' => 0, 'wards_created' => 0, 'failures' => []];

    protected $rules = [
        'ward_id' => 'required|exists:wards,id',
        'name'    => 'required|min:1|max:255',
        'price'   => 'required|numeric|min:0',
        'status'  => 'required|in:available,occupied,maintenance',
    ];

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function save()
    {
        $this->validate();

        if ($this->editingId) {
            Bed::findOrFail($this->editingId)->update([
                'ward_id' => $this->ward_id,
                'name'    => $this->name,
                'price'   => $this->price,
                'status'  => $this->status,
            ]);
            $this->dispatch('notify', ['type' => 'success', 'message' => 'Bed updated successfully.']);
        } else {
            Bed::create([
                'ward_id' => $this->ward_id,
                'name'    => $this->name,
                'price'   => $this->price,
                'status'  => $this->status,
            ]);
            $this->dispatch('notify', ['type' => 'success', 'message' => 'Bed created successfully.']);
        }

        $this->dispatch('hide-bed-modal');
        $this->resetForm();
    }

    public function create()
    {
        $this->resetForm();
        $this->dispatch('show-bed-modal');
    }

    public function edit($id)
    {
        $bed = Bed::findOrFail($id);
        $this->editingId = $id;
        $this->ward_id   = $bed->ward_id;
        $this->name      = $bed->name;
        $this->price     = $bed->price;
        $this->status    = $bed->status;
        $this->dispatch('show-bed-modal');
    }

    public function confirmDelete($id)
    {
        $this->deletingId = $id;
    }

    public function delete()
    {
        if ($this->deletingId) {
            Bed::destroy($this->deletingId);
            $this->deletingId = null;
            $this->dispatch('notify', ['type' => 'success', 'message' => 'Bed deleted successfully.']);
        }
    }

    public function cancelEdit()
    {
        $this->resetForm();
    }

    protected function resetForm()
    {
        $this->ward_id   = null;
        $this->name      = '';
        $this->price     = '';
        $this->status    = 'available';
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
            $import = new BedsImport();
            Excel::import($import, $this->excelFile->getRealPath());

            $this->importSummary = [
                'created'       => $import->getCreated(),
                'updated'       => $import->getUpdated(),
                'wards_created' => $import->getWardsCreated(),
                'failures'      => $import->getFailures(),
            ];

            $this->excelFile = null;
            $this->resetPage();

            $this->dispatch('notify', [
                'type'    => 'success',
                'message' => sprintf(
                    'Beds imported: %d created, %d updated, %d wards auto-created.',
                    $this->importSummary['created'],
                    $this->importSummary['updated'],
                    $this->importSummary['wards_created'],
                ),
            ]);
        } catch (\Throwable $e) {
            report($e);
            $this->dispatch('notify', ['type' => 'error', 'message' => 'Import failed. Check the file and try again.']);
        } finally {
            $this->isImporting = false;
        }
    }

    public function render()
    {
        $beds = Bed::with('ward')
            ->where('name', 'like', '%' . $this->search . '%')
            ->latest()
            ->paginate(10);

        return view('livewire.settings.admissions.bed-manager', [
            'beds'  => $beds,
            'wards' => Ward::orderBy('name')->get(),
        ]);
    }
}
