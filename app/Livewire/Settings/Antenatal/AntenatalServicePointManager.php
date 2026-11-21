<?php

namespace App\Livewire\Settings\Antenatal;

use App\Models\BranchSettings;
use App\Services\AntenatalServicePointService;
use Livewire\Component;

class AntenatalServicePointManager extends Component
{
    public $laboratory = '';
    public $radiology = '';
    public $pharmacy = '';

    protected $rules = [
        'laboratory' => 'nullable|string',
        'radiology' => 'nullable|string',
        'pharmacy' => 'nullable|string',
    ];

    public function mount(): void
    {
        $this->guard('read-settings');

        $points = app(AntenatalServicePointService::class)
            ->allFor(session('active_branch_id'));

        $this->laboratory = $points['laboratory'] ?? '';
        $this->radiology = $points['radiology'] ?? '';
        $this->pharmacy = $points['pharmacy'] ?? '';
    }

    public function save(): void
    {
        $this->guard('update-settings');
        $this->validate();

        $servicePoints = app(AntenatalServicePointService::class);

        foreach (['laboratory', 'radiology', 'pharmacy'] as $service) {
            $this->validateOnly($service, [
                $service => [
                    'nullable',
                    'string',
                    function ($attribute, $value, $fail) use ($servicePoints) {
                        if ($value && !$servicePoints->isValid($value)) {
                            $fail('Select a valid branch or clinic.');
                        }
                    },
                ],
            ]);
        }

        BranchSettings::updateOrCreate(
            ['branch_id' => session('active_branch_id')],
            ['antenatal_service_points' => [
                'laboratory' => $this->laboratory ?: null,
                'radiology' => $this->radiology ?: null,
                'pharmacy' => $this->pharmacy ?: null,
            ]]
        );

        $this->dispatch('notify', [
            'type' => 'success',
            'message' => 'Antenatal service points saved for this branch.',
        ]);
    }

    public function getLocationOptionsProperty()
    {
        return app(AntenatalServicePointService::class)->options();
    }

    public function render()
    {
        return view('livewire.settings.antenatal.antenatal-service-point-manager');
    }

    private function guard(string $permission): void
    {
        abort_unless(auth()->user()?->can($permission), 403);
    }
}
