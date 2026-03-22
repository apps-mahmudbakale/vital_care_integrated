<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\BranchSettings;
use App\Settings\SystemSettings;
use Illuminate\Http\Request;

class BranchSettingsController extends Controller
{
    public function edit(Branch $branch)
    {
        abort_unless(auth()->user()->hasRole('super-admin'), 403);
        $settings = BranchSettings::firstOrNew(['branch_id' => $branch->id]);
        $system = app(SystemSettings::class);
        return view('settings.branch-settings.edit', compact('branch', 'settings', 'system'));
    }

    public function update(Request $request, Branch $branch)
    {
        abort_unless(auth()->user()->hasRole('super-admin'), 403);

        $data = array_filter($request->only([
            'show_laboratory', 'show_pharmacy', 'show_radiology',
            'show_billing', 'show_admission', 'show_appointments',
            'clinic_type', 'auto_checkin', 'ris_mode_enabled',
            'show_ophthalmology', 'show_dental',
        ]), fn($v) => !is_null($v));

        // Checkboxes not submitted = false (not null)
        foreach (['show_laboratory','show_pharmacy','show_radiology','show_billing','show_admission','show_appointments','auto_checkin','ris_mode_enabled','show_ophthalmology','show_dental'] as $toggle) {
            $data[$toggle] = $request->boolean($toggle);
        }

        BranchSettings::updateOrCreate(
            ['branch_id' => $branch->id],
            $data
        );

        return redirect()->route('app.settings.branches.index')
            ->with('success', 'Branch settings updated.');
    }
}
