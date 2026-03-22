<?php

namespace App\Http\Controllers;

use App\Services\LicenseService;
use Illuminate\Http\Request;

class LicenseController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'role:super-admin']);
    }

    public function show()
    {
        $license = LicenseService::getLicense();
        $isValid = LicenseService::isLicenseValid();
        $daysRemaining = LicenseService::daysRemaining();
        $featureUnlocked = LicenseService::isFeatureUnlocked();
        $licenseUnlocked = LicenseService::isLicensePanelUnlocked();

        return view('license.index', compact('license', 'isValid', 'daysRemaining', 'featureUnlocked', 'licenseUnlocked'));
    }

    public function activate(Request $request)
    {
        $request->validate([
            'license_key' => 'required|string',
        ]);

        if (!LicenseService::activateWithKey($request->license_key)) {
            return back()->withErrors(['license_key' => 'Invalid or tampered license key. Please generate a new one via terminal.']);
        }

        return back()->with('success', 'License activated successfully.');
    }


    public function unlockLicensePanel(Request $request)
    {
        $request->validate(['access_key' => 'required|string']);

        if (LicenseService::unlockLicensePanel($request->access_key)) {
            return response()->json(['success' => true]);
        }

        return response()->json(['success' => false, 'message' => 'Invalid password.'], 422);
    }

    public function unlock(Request $request)
    {
        $request->validate([
            'access_key' => 'required|string',
        ]);

        if (LicenseService::unlockFeatures($request->access_key)) {
            return response()->json(['success' => true]);
        }

        return response()->json(['success' => false, 'message' => 'Invalid access key.'], 422);
    }

    public function lock()
    {
        LicenseService::lockFeatures();
        return back()->with('success', 'Feature toggles locked.');
    }
}
