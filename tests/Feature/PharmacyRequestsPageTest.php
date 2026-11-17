<?php

namespace Tests\Feature;

use App\Http\Controllers\DrugRequestController;
use App\Http\Controllers\PatientController;
use App\Http\Middleware\EnsureLicenseValid;
use App\Models\Branch;
use App\Models\DrugGeneric;
use App\Models\DrugRequest;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PharmacyRequestsPageTest extends TestCase
{
    use RefreshDatabase;

    // ---------------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------------

    private function makeBranch(): Branch
    {
        return Branch::create([
            'name'     => 'Test Branch ' . uniqid(),
            'code'     => strtoupper(uniqid()),
            'is_active' => true,
        ]);
    }

    private function makeUser(Branch $branch): User
    {
        $user = User::create([
            'firstname'      => 'Pharmacy',
            'lastname'       => 'Tester',
            'email'          => 'pharmacy' . uniqid() . '@example.com',
            'password'       => bcrypt('password'),
            'email_verified_at' => now(),
        ]);

        $role = Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $user->assignRole($role);
        $user->branches()->attach($branch->id);

        return $user;
    }

    private function makePatient(Branch $branch, User $user): Patient
    {
        return Patient::create([
            'branch_id'   => $branch->id,
            'hospital_no' => 'HOSP-' . uniqid(),
            'user_id'     => $user->id,
            'gender'      => 'male',
        ]);
    }

    private function makeGeneric(): DrugGeneric
    {
        return DrugGeneric::create(['name' => 'Paracetamol ' . uniqid()]);
    }

    // ---------------------------------------------------------------------
    // Tests
    // ---------------------------------------------------------------------

    /**
     * Regression: the tab partials must exist, otherwise the tab AJAX call
     * fails and the page falls back to the "Failed to load" error state.
     */
    public function test_pending_and_packaged_tab_partials_exist_and_render(): void
    {
        $this->assertTrue(view()->exists('drug-requests.partials.pending-requests'));
        $this->assertTrue(view()->exists('drug-requests.partials.packaged-requests'));
    }

    public function test_pending_tab_partial_renders_request_rows(): void
    {
        $branch = $this->makeBranch();
        $user = $this->makeUser($branch);
        $patient = $this->makePatient($branch, $user);
        $generic = $this->makeGeneric();

        DrugRequest::create([
            'patient_id'  => $patient->id,
            'generic_id'  => $generic->id,
            'quantity'    => 10,
            'dosage'      => '500mg',
            'frequency'   => 'Twice daily',
            'duration'    => 7,
            'duration_unit' => 'days',
            'status'      => 'pending',
            'user_id'     => $user->id,
            'bill_ref'    => 'BILL-' . uniqid(),
            'branch_id'   => $branch->id,
        ]);

        $response = app(DrugRequestController::class)->pending(Request::create('/app/drug-requests/tab/pending', 'GET'));

        $this->assertSame('drug-requests.partials.pending-requests', $response->name());
        $this->assertStringContainsString($generic->name, $response->render());
    }

    public function test_packaged_tab_partial_renders_request_rows(): void
    {
        $branch = $this->makeBranch();
        $user = $this->makeUser($branch);
        $patient = $this->makePatient($branch, $user);
        $generic = $this->makeGeneric();

        DrugRequest::create([
            'patient_id'  => $patient->id,
            'generic_id'  => $generic->id,
            'quantity'    => 10,
            'dosage'      => '500mg',
            'frequency'   => 'Twice daily',
            'duration'    => 7,
            'duration_unit' => 'days',
            'status'      => 'packaged',
            'user_id'     => $user->id,
            'bill_ref'    => 'BILL-' . uniqid(),
            'branch_id'   => $branch->id,
        ]);

        $response = app(DrugRequestController::class)->packaged(Request::create('/app/drug-requests/tab/packaged', 'GET'));

        $this->assertSame('drug-requests.partials.packaged-requests', $response->name());
        $this->assertStringContainsString($generic->name, $response->render());
    }

    public function test_generics_list_endpoint_returns_json(): void
    {
        $generic = $this->makeGeneric();

        $response = app(DrugRequestController::class)->genericsList(Request::create('/app/drug-generics-list', 'GET', ['q' => 'Paracetamol']));

        $this->assertSame(200, $response->getStatusCode());

        $payload = json_decode($response->getContent(), true);
        $this->assertNotEmpty($payload);
        $this->assertSame($generic->id, $payload[0]['id']);
        $this->assertSame($generic->name, $payload[0]['text']);
    }

    public function test_patient_search_endpoint_returns_json(): void
    {
        $branch = $this->makeBranch();
        $user = $this->makeUser($branch);
        $patient = $this->makePatient($branch, $user);

        $response = app(PatientController::class)->search(Request::create('/app/patients/search', 'GET', ['q' => 'Pharmacy']));

        $this->assertSame(200, $response->getStatusCode());

        $payload = json_decode($response->getContent(), true);
        $this->assertNotEmpty($payload);
        $this->assertSame($patient->id, $payload[0]['id']);
        $this->assertSame($patient->hospital_no, $payload[0]['hospital_no']);
    }

    public function test_store_creates_a_drug_request_for_every_row(): void
    {
        $branch = $this->makeBranch();
        $user = $this->makeUser($branch);
        $patient = $this->makePatient($branch, $user);
        $generic = $this->makeGeneric();

        $this->actingAs($user);
        session(['active_branch_id' => $branch->id]);

        $request = Request::create('/app/drug-requests', 'POST', [
            'patient_id' => $patient->id,
            'rows'       => [
                [
                    'generic_id'    => $generic->id,
                    'quantity'      => 5,
                    'dosage'        => '500mg',
                    'frequency'     => 'Twice daily',
                    'duration'      => 7,
                    'duration_unit' => 'days',
                    'notes'         => 'After meals',
                ],
            ],
        ]);

        app(DrugRequestController::class)->store($request);

        $this->assertDatabaseHas('drug_requests', [
            'patient_id' => $patient->id,
            'generic_id' => $generic->id,
            'quantity'   => 5,
            'status'     => 'pending',
        ]);
    }

    public function test_store_rejects_rows_without_required_fields(): void
    {
        $branch = $this->makeBranch();
        $user = $this->makeUser($branch);
        $patient = $this->makePatient($branch, $user);

        $this->actingAs($user);
        session(['active_branch_id' => $branch->id]);

        $request = Request::create('/app/drug-requests', 'POST', [
            'patient_id' => $patient->id,
            'rows'       => [
                ['generic_id' => '', 'quantity' => 0, 'dosage' => '', 'frequency' => '', 'duration' => 0, 'duration_unit' => ''],
            ],
        ]);

        $this->expectException(\Illuminate\Validation\ValidationException::class);

        try {
            app(DrugRequestController::class)->store($request);
        } finally {
            DB::rollBack();
        }
    }

    /**
     * The retry button must not rely on a global `loadTab` function, since the
     * page script runs inside an IIFE (it would throw ReferenceError).
     */
    public function test_pharmacy_requests_page_does_not_inline_call_loadtab(): void
    {
        $branch = $this->makeBranch();
        $user = $this->makeUser($branch);

        $response = $this->withoutMiddleware(EnsureLicenseValid::class)
            ->actingAs($user)
            ->get(route('app.drug-requests.index'));

        $response->assertOk();

        $content = $response->getContent();
        $this->assertStringNotContainsString("onclick=\"loadTab(", $content);
        $this->assertStringContainsString('data-retry-tab', $content);
    }
}
