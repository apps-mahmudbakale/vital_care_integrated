<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\BranchServiceAvailability;
use App\Models\BranchSettings;
use App\Models\Consumable;
use App\Models\Drug;
use App\Models\DrugGeneric;
use App\Models\LabTest;
use App\Models\Procedure;
use App\Models\RadiologyTest;
use App\Settings\SystemSettings;
use Illuminate\Http\Request;

class BranchSettingsController extends Controller
{
    public function edit(Branch $branch)
    {
        abort_unless(auth()->user()->hasRole('super-admin'), 403);
        $settings = BranchSettings::firstOrNew(['branch_id' => $branch->id]);
        $system = app(SystemSettings::class);

        $labTests        = LabTest::with('category')->orderBy('name')->get();
        $radiologyTests  = RadiologyTest::with('category')->orderBy('name')->get();
        $drugs           = DrugGeneric::with('category')->orderBy('name')->get();
        $procedures      = Procedure::with('category')->orderBy('name')->get();
        $consumables     = Consumable::with('category')->orderBy('name')->get();

        $availableIds = [];
        foreach (['lab_test', 'radiology_test', 'drug', 'procedure', 'consumable'] as $type) {
            $availableIds[$type] = BranchServiceAvailability::where('branch_id', $branch->id)
                ->where('service_type', $type)
                ->where('is_available', true)
                ->pluck('service_id')
                ->toArray();
        }

        return view('settings.branch-settings.edit', compact(
            'branch', 'settings', 'system',
            'labTests', 'radiologyTests', 'drugs', 'procedures', 'consumables',
            'availableIds'
        ));
    }

    public function update(Request $request, Branch $branch)
    {
        abort_unless(auth()->user()->hasRole('super-admin'), 403);

        $data = array_filter($request->only([
            'show_laboratory', 'show_pharmacy', 'show_radiology',
            'show_billing', 'show_admission', 'show_appointments',
            'clinic_type', 'auto_checkin', 'ris_mode_enabled',
            'show_ophthalmology', 'show_dental', 'show_antenatal', 'show_dialysis',
            'show_medical_reports',
        ]), fn($v) => !is_null($v));

        // Checkboxes not submitted = false (not null)
        foreach (['show_laboratory','show_pharmacy','show_radiology','show_billing','show_admission','show_appointments','auto_checkin','ris_mode_enabled','show_ophthalmology','show_dental','show_antenatal','show_dialysis','show_medical_reports'] as $toggle) {
            $data[$toggle] = $request->boolean($toggle);
        }

        BranchSettings::updateOrCreate(
            ['branch_id' => $branch->id],
            $data
        );

        // Sync service availability for all types
        $serviceMap = [
            'lab_test'       => ['input' => 'lab_tests',       'model' => LabTest::class],
            'radiology_test' => ['input' => 'radiology_tests',  'model' => RadiologyTest::class],
            'drug'           => ['input' => 'drugs',            'model' => DrugGeneric::class],
            'procedure'      => ['input' => 'procedures',       'model' => Procedure::class],
            'consumable'     => ['input' => 'consumables',      'model' => Consumable::class],
        ];

        foreach ($serviceMap as $type => $config) {
            $selectedIds = $request->input($config['input'], []);
            $config['model']::orderBy('id')->pluck('id')->each(function ($id) use ($branch, $type, $selectedIds) {
                BranchServiceAvailability::updateOrCreate(
                    ['branch_id' => $branch->id, 'service_type' => $type, 'service_id' => $id],
                    ['is_available' => in_array($id, $selectedIds)]
                );
            });
        }

        return redirect()->route('app.settings.branches.index')
            ->with('success', 'Branch settings updated.');
    }
}
