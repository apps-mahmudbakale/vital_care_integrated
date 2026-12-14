<?php

namespace App\Livewire\Settings\Admissions;

use App\Imports\WardsImport;
use App\Models\Ward;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

class WardManager extends Component
{
    use WithFileUploads, WithPagination;

    protected $paginationTheme = 'bootstrap';

    public $name;
    public $location;
    public $description;
    public $nursing_charge = 0;
    public string $search = '';
    public ?int $editingId = null;
    public ?int $deletingId = null;

    // Import
    public $excelFile;
    public bool $isImporting = false;
    public array $importSummary = [
        'wards_created' => 0,
        'wards_updated' => 0,
        'beds_created'  => 0,
        'beds_updated'  => 0,
        'failures'      => [],
    ];

    protected $rules = [
        'name'            => 'required|min:2|max:255',
        'location'        => 'nullable|max:255',
        'description'     => 'nullable|max:500',
        'nursing_charge'  => 'nullable|numeric|min:0',
    ];

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function save()
    {
        $this->validate();

        if ($this->editingId) {
            $ward = Ward::find($this->editingId);
            $ward->update([
                'name'           => $this->name,
                'location'       => $this->location,
                'description'    => $this->description,
                'nursing_charge' => $this->nursing_charge ?? 0,
            ]);
            $this->dispatch('notify', ['type' => 'success', 'message' => 'Ward updated successfully.']);
        } else {
            Ward::create([
                'name'           => $this->name,
                'location'       => $this->location,
                'description'    => $this->description,
                'nursing_charge' => $this->nursing_charge ?? 0,
            ]);
            $this->dispatch('notify', ['type' => 'success', 'message' => 'Ward created successfully.']);
        }

        $this->dispatch('hide-ward-modal');
        $this->resetForm();
    }

    public function create()
    {
        $this->resetForm();
        $this->dispatch('show-ward-modal');
    }

    public function edit($id)
    {
        $ward = Ward::findOrFail($id);
        $this->editingId        = $id;
        $this->name             = $ward->name;
        $this->location         = $ward->location;
        $this->description      = $ward->description;
        $this->nursing_charge   = $ward->nursing_charge;
        $this->dispatch('show-ward-modal');
    }

    public function confirmDelete($id)
    {
        $this->deletingId = $id;
    }

    public function delete()
    {
        if ($this->deletingId) {
            Ward::destroy($this->deletingId);
            $this->deletingId = null;
            $this->dispatch('notify', ['type' => 'success', 'message' => 'Ward deleted successfully.']);
        }
    }

    public function cancelEdit()
    {
        $this->resetForm();
    }

    protected function resetForm()
    {
        $this->name           = '';
        $this->location       = '';
        $this->description    = '';
        $this->nursing_charge = 0;
        $this->editingId      = null;
        $this->resetErrorBag();
    }

    public function importExcel(): void
    {
        $this->validateOnly('excelFile', [
            'excelFile' => 'required|file|mimes:xlsx,xls,csv|max:10240',
        ]);

        $this->isImporting = true;

        try {
            $import = new WardsImport();
            Excel::import($import, $this->excelFile->getRealPath());

            $this->importSummary = [
                'wards_created' => $import->getWardsCreated(),
                'wards_updated' => $import->getWardsUpdated(),
                'beds_created'  => $import->getBedsCreated(),
                'beds_updated'  => $import->getBedsUpdated(),
                'failures'      => $import->getFailures(),
            ];

            $this->excelFile = null;
            $this->resetPage();

            $wardMsg = sprintf('%d ward(s) created, %d updated',
                $this->importSummary['wards_created'],
                $this->importSummary['wards_updated'],
            );
            $bedMsg = ($this->importSummary['beds_created'] + $this->importSummary['beds_updated'] > 0)
                ? sprintf(', %d bed(s) created, %d updated',
                    $this->importSummary['beds_created'],
                    $this->importSummary['beds_updated'],
                )
                : '';

            $this->dispatch('notify', [
                'type'    => 'success',
                'message' => 'Import complete — ' . $wardMsg . $bedMsg . '.',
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
        $wards = Ward::withCount('beds')
            ->where('name', 'like', '%' . $this->search . '%')
            ->latest()
            ->paginate(5);

        return view('livewire.settings.admissions.ward-manager', [
            'wards' => $wards,
        ]);
    }
}
