<?php

namespace App\Livewire\Settings\Laboratory;

use App\Models\LabCategory;
use App\Models\LabTest;
use App\Models\LabTemplate;
use Livewire\Component;

class LabTestForm extends Component
{
    public ?int $labTestId = null;

    public $lab_category_id = '';
    public $name = '';
    public $price = 0.00;
    public $template = '';

    protected $rules = [
        'lab_category_id' => 'required|exists:lab_categories,id',
        'name'            => 'required|min:2|max:255',
        'price'           => 'required|numeric|min:0',
        'template'        => 'required|exists:lab_templates,id',
    ];

    public function mount(?int $labTestId = null): void
    {
        $this->labTestId = $labTestId;

        if ($labTestId) {
            $test = LabTest::findOrFail($labTestId);
            $this->lab_category_id = $test->lab_category_id;
            $this->name            = $test->name;
            $this->price           = $test->price;
            $this->template        = $test->template_id;
        }
    }

    public function save(): void
    {
        $this->validate();

        if ($this->labTestId) {
            $test = LabTest::findOrFail($this->labTestId);
            $test->update([
                'lab_category_id' => $this->lab_category_id,
                'name'            => $this->name,
                'price'           => $this->price,
                'template_id'     => $this->template,
            ]);
            $this->dispatch('notify', ['type' => 'success', 'message' => 'Lab Test updated successfully.']);
        } else {
            LabTest::create([
                'lab_category_id' => $this->lab_category_id,
                'name'            => $this->name,
                'price'           => $this->price,
                'template_id'     => $this->template,
            ]);
            $this->dispatch('notify', ['type' => 'success', 'message' => 'Lab Test created successfully.']);
        }

        $this->dispatch('close-modal');
        $this->dispatch('refresh-tests');
    }

    public function render()
    {
        return view('livewire.settings.laboratory.lab-test-form', [
            'categories' => LabCategory::orderBy('name')->get(),
            'templates'  => LabTemplate::orderBy('name')->get(),
        ]);
    }
}
