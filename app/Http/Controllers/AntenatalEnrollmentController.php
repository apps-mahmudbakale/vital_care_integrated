<?php

namespace App\Http\Controllers;

use App\Models\AntenatalEnrollment;
use App\Models\AntenatalPackage;
use App\Models\Patient;
use App\Services\AntenatalEnrollmentService;
use Illuminate\Http\Request;

class AntenatalEnrollmentController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('read-antenatal');

        $status = $request->get('status', 'active');
        $search = $request->get('search', '');
        $package_id = $request->get('package_id', '');

        $query = AntenatalEnrollment::with(['patient.user', 'package']);

        if ($status === 'active') {
            $query->where('is_active', true);
        } else {
            $query->where('is_active', false);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('patient.user', function ($uq) use ($search) {
                    $uq->where('firstname', 'like', "%{$search}%")
                       ->orWhere('lastname', 'like', "%{$search}%");
                })->orWhereHas('patient', function ($pq) use ($search) {
                    $pq->where('hospital_no', 'like', "%{$search}%");
                });
            });
        }

        if ($package_id) {
            $query->where('antenatal_package_id', $package_id);
        }

        $enrollments = $query->latest()->paginate(20);
        $packages = AntenatalPackage::all();

        return view('antenatal.index', compact('enrollments', 'status', 'search', 'package_id', 'packages'));
    }

    public function create()
    {
        $this->authorize('create-antenatal');

        return view('antenatal.create', [
            'packages' => AntenatalPackage::where('status', true)->get(),
            'patients' => Patient::with('user')->latest()->limit(50)->get(),
        ]);
    }

    public function store(Request $request)
    {
        $this->authorize('create-antenatal');

        $data = $this->validateEnrollment($request);
        $enrollment = app(AntenatalEnrollmentService::class)->create($data);

        return redirect()->route('app.antenatal-enrollments.show', $enrollment)
            ->with('success', 'Patient enrolled successfully.');
    }

    public function show(AntenatalEnrollment $antenatal_enrollment)
    {
        $this->authorize('read-antenatal');

        $antenatal_enrollment->load(['patient.user', 'patient.religion', 'patient.hmo', 'package.items.itemable']);
        $patient = $antenatal_enrollment->patient->user;
        $patient_record = $antenatal_enrollment->patient;

        $outstanding_balance = $patient_record?->payableBalance() ?? 0;
        $wallet_balance = $patient_record->wallet?->balance ?? 0;

        return view('antenatal.show', [
            'enrollment' => $antenatal_enrollment,
            'patient' => $patient,
            'patient_record' => $patient_record,
            'outstanding_balance' => $outstanding_balance,
            'wallet_balance' => $wallet_balance,
        ]);
    }

    public function edit(AntenatalEnrollment $antenatal_enrollment)
    {
        $this->authorize('update-antenatal');

        return view('antenatal.edit', [
            'enrollment' => $antenatal_enrollment,
            'packages' => AntenatalPackage::where('status', true)->get(),
            'patients' => Patient::with('user')->whereKey($antenatal_enrollment->patient_id)->get(),
        ]);
    }

    public function update(Request $request, AntenatalEnrollment $antenatal_enrollment)
    {
        $this->authorize('update-antenatal');

        $data = $this->validateEnrollment($request);
        app(AntenatalEnrollmentService::class)->update($antenatal_enrollment, $data);

        return redirect()->route('app.antenatal-enrollments.show', $antenatal_enrollment)
            ->with('success', 'Antenatal enrollment updated.');
    }

    public function destroy(AntenatalEnrollment $antenatal_enrollment)
    {
        $this->authorize('delete-antenatal');

        $antenatal_enrollment->delete();

        return redirect()->route('app.antenatal-enrollments.index')
            ->with('success', 'Antenatal enrollment deleted.');
    }

    public function complete(AntenatalEnrollment $antenatal_enrollment)
    {
        $this->authorize('update-antenatal');

        $antenatal_enrollment->complete();

        return redirect()->route('app.antenatal-enrollments.show', $antenatal_enrollment)
            ->with('success', 'Antenatal episode closed.');
    }

    public function reopen(AntenatalEnrollment $antenatal_enrollment)
    {
        $this->authorize('update-antenatal');

        $antenatal_enrollment->reopen();

        return redirect()->route('app.antenatal-enrollments.show', $antenatal_enrollment)
            ->with('success', 'Antenatal episode reopened.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateEnrollment(Request $request): array
    {
        return $request->validate([
            'patient_id' => ['required', 'exists:patients,id'],
            'antenatal_package_id' => ['required', 'exists:antenatal_packages,id'],
            'start_date' => ['nullable', 'date'],
            'lmp' => ['nullable', 'date'],
            'gravida' => ['nullable', 'integer', 'min:0'],
            'parity' => ['nullable', 'integer', 'min:0'],
            'current_pregnancy' => ['nullable', 'string', 'max:20'],
            'alive' => ['nullable', 'integer', 'min:0'],
            'miscarriage' => ['nullable', 'integer', 'min:0'],
            'indication' => ['nullable', 'string'],
        ]);
    }
}
