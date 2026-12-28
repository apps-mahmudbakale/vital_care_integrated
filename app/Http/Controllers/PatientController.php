<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Billing;
use App\Models\Patient;
use App\Models\Scopes\BranchScope;
use App\Services\Billing\BillingService;
use App\Services\Billing\PriceBreakdown;

class PatientController extends Controller
{
    /**
     * AJAX: search patients by name, hospital number or phone (JSON).
     */
    public function search(Request $request)
    {
        $q = trim((string) $request->get('q', ''));

        if ($q === '') {
            return response()->json([]);
        }

        $like = "%{$q}%";

        $patients = \App\Models\Patient::with('user')
            ->where(function ($query) use ($like) {
                $query->where('hospital_no', 'like', $like)
                      ->orWhere('phone', 'like', $like)
                      ->orWhereHas('user', fn ($u) => $u
                          ->where('firstname', 'like', $like)
                          ->orWhere('lastname', 'like', $like)
                          ->orWhere('phone', 'like', $like)
                          ->orWhereRaw("CONCAT(firstname, ' ', lastname) LIKE ?", [$like])
                      );
            })
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->map(fn ($patient) => [
                'id'          => $patient->id,
                'name'        => $patient->user?->FullName(),
                'hospital_no' => $patient->hospital_no,
                'phone'       => $patient->phone ?? $patient->user?->phone,
            ]);

        return response()->json($patients);
    }

    public function index()
    {
        return view('patients.index');
    }

    public function create()
    {
        $settings = app(\App\Settings\SystemSettings::class);
        $religions = \App\Models\Religion::all();
        $hmoGroups = \App\Models\HmoGroup::with('plans')->orderBy('name')->get();
        $hmoPlans = \App\Models\HmoPlan::with('hmoGroup')->get();
        $states = [
            'Abia', 'Adamawa', 'Akwa Ibom', 'Anambra', 'Bauchi', 'Bayelsa', 'Benue', 'Borno',
            'Cross River', 'Delta', 'Ebonyi', 'Edo', 'Ekiti', 'Enugu', 'FCT - Abuja', 'Gombe',
            'Imo', 'Jagawa', 'Kaduna', 'Kano', 'Katsina', 'Kebbi', 'Kogi', 'Kwara', 'Lagos',
            'Nasarawa', 'Niger', 'Ogun', 'Ondo', 'Osun', 'Oyo', 'Plateau', 'Rivers', 'Sokoto',
            'Taraba', 'Yobe', 'Zamfara'
        ];
        
        // Data placeholder for pre-filling, e.g. from a temporary registration
        $data = request('temp_id') ? \App\Models\Patient::find(request('temp_id')) : (object)[
            'id' => '',
            'firstname' => '',
            'middlename' => '',
            'lastname' => '',
            'email' => '',
            'phone' => '',
            'gender' => '',
            'date_of_birth' => '',
            'religion_id' => '',
            'marital_status' => '',
            'occupation' => '',
            'tribe' => '',
            'disability' => '',
            'state_of_residence' => '',
            'lga_of_residence' => '',
            'residential_address' => '',
            'next_of_kin_name' => '',
            'next_of_kin_relationship' => '',
            'next_of_kin_phone' => '',
            'next_of_kin_address' => '',
        ];

        // Resolve the default plan so the create form pre-selects it
        $defaultPlan = \App\Models\HmoPlan::where('is_default', true)->first()
            ?? \App\Models\HmoPlan::where('is_insurance', false)->orderBy('id')->first();

        return view('patients.create', compact('settings', 'religions', 'hmoGroups', 'hmoPlans', 'states', 'data', 'defaultPlan'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'firstname' => 'required|string|max:255',
            'middlename' => 'nullable|string|max:255',
            'lastname' => 'required|string|max:255',
            'email' => 'nullable|email|unique:users,email',
            'phone' => 'nullable|string|max:20',
            'date_of_birth' => 'required|date',
            'gender' => 'required|string',
            'avatar' => 'nullable|image|max:2048',
            
            // Patient specific
            'marital_status' => 'required|string',
            'religion_id' => 'required|exists:religions,id',
            'tribe' => 'nullable|string',
            'disability' => 'nullable|string',
            'occupation' => 'required|string|max:255',
            'residential_address' => 'required|string',
            'state_of_residence' => 'required|string|max:255',
            'lga_of_residence' => 'required|string|max:255',
            'next_of_kin_name' => 'required|string|max:255',
            'next_of_kin_relationship' => 'required|string|max:255',
            'next_of_kin_phone' => 'required|string|max:255',
            'next_of_kin_address' => 'required|string',
            'hmo_id' => 'nullable|exists:hmo_groups,id',
            'hmo_plan_id' => 'nullable|exists:hmo_plans,id',
            'dependent' => 'nullable|string',
            'principal_id' => 'nullable|string',
            'member_no' => 'nullable|string|max:255',
            'plan_valid_from' => 'nullable|date',
            'plan_valid_to' => 'nullable|date|after_or_equal:plan_valid_from',
            'hospital_no' => 'nullable|string|unique:patients,hospital_no',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        // Generate Hospital No if not provided
        if (empty($validated['hospital_no'])) {
            $system = app(\App\Settings\SystemSettings::class);
            $branch = \App\Models\Branch::find(session('active_branch_id'));
            $prefix = ($branch?->hospital_number_prefix) ?: ($system->hospital_number_prefix ?: 'EMR');

            // Count globally across all branches for uniqueness
            $count = \App\Models\Patient::withoutGlobalScopes()->count() + 1;
            $validated['hospital_no'] = $prefix . str_pad($count, 4, '0', STR_PAD_LEFT);

            // Ensure uniqueness in case of collision
            while (\App\Models\Patient::withoutGlobalScopes()->where('hospital_no', $validated['hospital_no'])->exists()) {
                $count++;
                $validated['hospital_no'] = $prefix . str_pad($count, 4, '0', STR_PAD_LEFT);
            }
        }

        // Create User
        $user = \App\Models\User::create([
            'firstname' => $validated['firstname'],
            'lastname' => $validated['lastname'],
            'email' => $validated['email'] ?? null, // optional for patients
            'phone' => $validated['phone'],
            'password' => bcrypt($validated['phone'] ?? '12345678'), // Default password is phone
        ]);

       

        $activeBranchId = session('active_branch_id');
        if (!$activeBranchId) {
            abort(403, 'No active branch selected. Please select a branch first.');
        }

        // Store patient photo if uploaded
        $photoPath = $request->hasFile('photo')
            ? $request->file('photo')->store('patients', 'public')
            : null;

        // Create Patient
        $patient = $user->patient()->create([
            'branch_id' => $activeBranchId,
            'hospital_no' => $validated['hospital_no'],
            'photo' => $photoPath,
            'middlename' => $validated['middlename'],
            'date_of_birth' => $validated['date_of_birth'],
            'gender' => $validated['gender'],
            'phone' => $validated['phone'],
            'religion_id' => $validated['religion_id'],
            'tribe' => $validated['tribe'],
            'disability' => $validated['disability'],
            'occupation' => $validated['occupation'],
            'marital_status' => $validated['marital_status'],
            'residential_address' => $validated['residential_address'],
            'state_of_residence' => $validated['state_of_residence'],
            'lga_of_residence' => $validated['lga_of_residence'],
            'next_of_kin_name' => $validated['next_of_kin_name'],
            'next_of_kin_relationship' => $validated['next_of_kin_relationship'],
            'next_of_kin_phone' => $validated['next_of_kin_phone'],
            'next_of_kin_address' => $validated['next_of_kin_address'],
            'hmo_id'      => $validated['hmo_id'] ?? null,
            // If no plan was selected, assign the default plan automatically
            'hmo_plan_id' => $validated['hmo_plan_id'] ?? \App\Models\HmoPlan::where('is_default', true)->value('id'),
            'dependent' => $validated['dependent'] ?? null,
            'principal_id' => $validated['principal_id'] ?? null,
            'member_no' => $validated['member_no'] ?? null,
            'plan_valid_from' => $validated['plan_valid_from'] ?? null,
            'plan_valid_to' => $validated['plan_valid_to'] ?? null,
        ]);
        
        // Assign a default role if needed, e.g. 'Patient'
        // $user->assignRole('Patient');

        $this->chargeEnrollmentFee($patient);

        return redirect()->route('app.patients.index')->with('success', 'Patient registered successfully. Hospital ID: ' . $patient->hospital_no);
    }

    public function edit(\App\Models\Patient $patient)
    {
        // Load patient without branch scoping to allow access from any branch
        $patient = \App\Models\Patient::withoutGlobalScope(\App\Models\Scopes\BranchScope::class)->find($patient->id);
        
        $settings = app(\App\Settings\SystemSettings::class);
        $religions = \App\Models\Religion::all();
        $hmoGroups = \App\Models\HmoGroup::with('plans')->orderBy('name')->get();
        $hmoPlans = \App\Models\HmoPlan::with('hmoGroup')->get();
        $states = [
            'Abia', 'Adamawa', 'Akwa Ibom', 'Anambra', 'Bauchi', 'Bayelsa', 'Benue', 'Borno',
            'Cross River', 'Delta', 'Ebonyi', 'Edo', 'Ekiti', 'Enugu', 'FCT - Abuja', 'Gombe',
            'Imo', 'Jagawa', 'Kaduna', 'Kano', 'Katsina', 'Kebbi', 'Kogi', 'Kwara', 'Lagos',
            'Nasarawa', 'Niger', 'Ogun', 'Ondo', 'Osun', 'Oyo', 'Plateau', 'Rivers', 'Sokoto',
            'Taraba', 'Yobe', 'Zamfara'
        ];
        
        $data = $patient;
        $data->firstname = $patient->user->firstname;
        $data->lastname = $patient->user->lastname;
        $data->email = $patient->user->email;

        return view('patients.edit', compact('settings', 'religions', 'hmoGroups', 'hmoPlans', 'states', 'data', 'patient'));
    }

    public function update(Request $request, \App\Models\Patient $patient)
    {
        $validated = $request->validate([
            'firstname' => 'required|string|max:255',
            'lastname' => 'required|string|max:255',
            'email' => 'nullable|email|unique:users,email,' . $patient->user_id,
            'phone' => 'nullable|string|max:20',
            'date_of_birth' => 'required|date',
            'gender' => 'required|string',
            'marital_status' => 'required|string',
            'religion_id' => 'required|exists:religions,id',
            'tribe' => 'nullable|string',
            'occupation' => 'required|string|max:255',
            'residential_address' => 'required|string',
            'state_of_residence' => 'required|string|max:255',
            'lga_of_residence' => 'required|string|max:255',
            'next_of_kin_name' => 'required|string|max:255',
            'next_of_kin_relationship' => 'required|string|max:255',
            'next_of_kin_phone' => 'required|string|max:255',
            'next_of_kin_address' => 'required|string',
            'hmo_plan_id' => 'nullable|exists:hmo_plans,id',
            'hmo_id' => 'nullable|exists:hmo_groups,id',
            'dependent' => 'nullable|string',
            'principal_id' => 'nullable|string',
            'member_no' => 'nullable|string|max:255',
            'enrollee_id' => 'nullable|string|max:255',
            'plan_valid_from' => 'nullable|date',
            'plan_valid_to' => 'nullable|date|after_or_equal:plan_valid_from',
            'hmo_expiry_date' => 'nullable|date',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        $patient->user->update([
            'firstname' => $validated['firstname'],
            'lastname' => $validated['lastname'],
            'email' => $validated['email'] ?? null, // optional for patients
            'phone' => $validated['phone'],
        ]);

        $previousPlanId = $patient->hmo_plan_id;

        if ($request->hasFile('photo')) {
            if ($patient->photo) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($patient->photo);
            }
            $patient->photo = $request->file('photo')->store('patients', 'public');
        }

        $patient->update([
            'middlename' => $request->middlename,
            'date_of_birth' => $validated['date_of_birth'],
            'gender' => $validated['gender'],
            'phone' => $validated['phone'],
            'religion_id' => $validated['religion_id'],
            'tribe' => $validated['tribe'],
            'occupation' => $validated['occupation'],
            'marital_status' => $validated['marital_status'],
            'residential_address' => $validated['residential_address'],
            'state_of_residence' => $validated['state_of_residence'],
            'lga_of_residence' => $validated['lga_of_residence'],
            'next_of_kin_name' => $validated['next_of_kin_name'],
            'next_of_kin_relationship' => $validated['next_of_kin_relationship'],
            'next_of_kin_phone' => $validated['next_of_kin_phone'],
            'next_of_kin_address' => $validated['next_of_kin_address'],
            'hmo_plan_id' => $validated['hmo_plan_id'] ?? null,
            'hmo_id' => $validated['hmo_id'] ?? null,
            'dependent' => $validated['dependent'] ?? null,
            'principal_id' => $validated['principal_id'] ?? null,
            'member_no' => $validated['enrollee_id'] ?? $validated['member_no'] ?? null,
            'plan_valid_from' => $validated['plan_valid_from'] ?? null,
            'plan_valid_to' => $validated['plan_valid_to'] ?? $validated['hmo_expiry_date'] ?? null,
        ]);

        $this->chargeEnrollmentFee($patient, $previousPlanId);

        return redirect()->route('app.patients.show', $patient->id)->with('success', 'Patient updated successfully.');
    }

    public function updatePhoto(Request $request, \App\Models\Patient $patient)
    {
        $request->validate([
            'photo' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        if ($patient->photo) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($patient->photo);
        }

        $patient->update([
            'photo' => $request->file('photo')->store('patients', 'public'),
        ]);

        return redirect()->route('app.patients.show', $patient->id)->with('success', 'Patient photo updated.');
    }

    public function show(\App\Models\Patient $patient)
    {
        // Load patient without branch scoping to allow access from any branch
        $patient = \App\Models\Patient::withoutGlobalScope(\App\Models\Scopes\BranchScope::class)->find($patient->id);
        
        $patient->load(['user', 'religion', 'hmo', 'checkIns' => function($query) {
        $query->latest();
    }, 'wallet', 'transactions' => function($query) {
        $query->latest();
    }, 'vitals' => function($query) {
        $query->latest();
    }, 'allergies', 'diagnoses']);
    $outstanding_balance = $patient->payableBalance();
    $wallet_balance = $patient->wallet ? $patient->wallet->balance : 0;
    $credit_limit = $patient->wallet ? $patient->wallet->credit_limit : 0;
    $credit_used = $patient->wallet ? $patient->wallet->credit_used : 0;
    $wallet_transactions = $patient->wallet
        ? $patient->wallet->transactions()->latest()->take(10)->get()
        : collect();
    $cash_points = \App\Models\CashPoint::orderBy('name')->get();
    $payment_methods = \App\Models\PaymentMethod::orderBy('name')->get();

    $bills = app(\App\Services\Billing\BillQueryService::class)->profileData(
        \App\Services\Billing\BillQueryService::MODE_PATIENT_PROFILE,
        request()->only(['type', 'payer', 'plan_id', 'category', 'status', 'start', 'stop', 'search']) + ['patient_id' => $patient->id],
        fn () => [
            'action' => route('app.patients.show', $patient),
            'patient_id' => $patient->id,
            'admission_id' => null,
        ]
    );

        return view('patients.show', compact('patient', 'outstanding_balance', 'wallet_balance', 'credit_limit', 'credit_used', 'wallet_transactions', 'cash_points', 'payment_methods', 'bills'));
    }

    /**
     * Soft-delete a patient profile while retaining medical and billing history.
     */
    public function destroy($patientId)
    {
        $this->authorize('delete-patients');

        $patient = \App\Models\Patient::withoutGlobalScope(BranchScope::class)->findOrFail($patientId);
        $patient->delete();

        return redirect()->route('app.patients.index')->with('success', 'Patient profile deleted successfully.');
    }

    /**
     * Raise the plan's enrollment fee as a patient charge when the patient is
     * enrolled on a self-pay (private) plan. Insurance (HMO) plans are excluded
     * because their enrollment fee is settled between the facility and the HMO.
     * Pass $previousPlanId on updates so the fee is only charged when the plan
     * actually changes.
     */
    private function chargeEnrollmentFee(Patient $patient, ?int $previousPlanId = null): void
    {
        $plan = $patient->hmo_plan_id ? \App\Models\HmoPlan::find($patient->hmo_plan_id) : null;

        if (! $plan || ! $plan->isSelfPay() || (float) $plan->enrollment_amount <= 0) {
            return;
        }

        if ($previousPlanId !== null && (int) $previousPlanId === (int) $plan->id) {
            return;
        }

        $fee = (float) $plan->enrollment_amount;

        app(BillingService::class)->createCharge(
            $plan,
            'enrollment',
            'ENROLL-' . $patient->id . '-' . now()->timestamp,
            $patient,
            1,
            [
                'label'     => 'Enrollment Fee',
                'breakdown' => new PriceBreakdown(
                    gross: $fee,
                    covered: 0.0,
                    payable: $fee,
                    coPay: 100,
                    planId: $plan->id,
                    coveredByPlan: false,
                    serviceItemId: null,
                ),
            ]
        );
    }
}
