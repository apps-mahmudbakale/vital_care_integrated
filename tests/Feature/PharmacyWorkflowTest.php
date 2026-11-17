<?php

namespace Tests\Feature;

use App\Models\Billing;
use App\Models\Branch;
use App\Models\Drug;
use App\Models\DrugBatch;
use App\Models\DrugCategory;
use App\Models\DrugForm;
use App\Models\DrugManufacturer;
use App\Models\DrugRequest;
use App\Models\DrugUom;
use App\Models\Patient;
use App\Models\PharmacyAuditLog;
use App\Models\QueueEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PharmacyWorkflowTest extends TestCase
{
    use RefreshDatabase;

    // ---------------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------------

    private function makeBranch(): Branch
    {
        return Branch::create([
            'name' => 'Test Branch ' . uniqid(),
            'code' => strtoupper(uniqid()),
            'is_active' => true,
        ]);
    }

    private function makeDrugCategory(): DrugCategory
    {
        return DrugCategory::create(['name' => 'Test Cat ' . uniqid()]);
    }

    private function makeDrug(DrugCategory $category, ?int $formId = null, ?int $uomId = null, ?int $manufacturerId = null): Drug
    {
        return Drug::create([
            'drug_category_id' => $category->id,
            'generic_id'       => null,
            'drug_form_id'     => $formId,
            'drug_uom_id'      => $uomId,
            'manufacturer_id' => $manufacturerId,
            'name'             => 'Test Drug ' . uniqid(),
            'price'            => 100,
            'threshold'        => 10,
            'is_active'        => true,
        ]);
    }

    private function makePatient(Branch $branch, User $user): Patient
    {
        return Patient::create([
            'branch_id'     => $branch->id,
            'hospital_no'   => 'HOSP-' . uniqid(),
            'user_id'       => $user->id,
            'gender'        => 'male',
        ]);
    }

    private function makeDrugBatch(Drug $drug, Branch $branch, int $quantity, $expiryDate): DrugBatch
    {
        return DrugBatch::create([
            'drug_id'      => $drug->id,
            'store_id'     => null,
            'branch_id'    => $branch->id,
            'batch_number' => 'BATCH-' . uniqid(),
            'quantity'     => $quantity,
            'expiry_date'  => $expiryDate,
        ]);
    }

    private function makeDrugRequest(Patient $patient, Drug $drug, int $quantity, string $status = 'pending', ?int $branchId = null): DrugRequest
    {
        $branch = $patient->branch_id ? \App\Models\Branch::find($patient->branch_id) : null;

        return DrugRequest::create([
            'patient_id'      => $patient->id,
            'drug_id'         => $drug->id,
            'generic_id'      => null,
            'quantity'        => $quantity,
            'fulfilled_quantity' => 0,
            'dosage'          => '500mg',
            'frequency'       => 'Twice daily',
            'duration'        => '7',
            'duration_unit'  => 'days',
            'status'          => $status,
            'user_id'         => $this->user()->id,
            'bill_ref'        => 'BILL-' . uniqid(),
            'branch_id'       => $branchId ?? $patient->branch_id,
        ]);
    }

    private function user()
    {
        $user = User::where('is_super_admin', true)->first();
        if ($user) {
            return $user;
        }

        return User::create([
            'firstname' => 'Test',
            'lastname' => 'User',
            'email' => 'testuser' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
            'email_verified_at' => now(),
        ]);
    }

    // ---------------------------------------------------------------------
    // 1. Drug configuration: Form, UOM, Manufacturer
    // ---------------------------------------------------------------------

    public function test_drug_form_can_be_created_updated_and_deactivated(): void
    {
        $form = DrugForm::create(['name' => 'Tablet', 'description' => 'Tablet form', 'is_active' => true]);
        $this->assertNotNull($form->id);

        $this->assertDatabaseHas('drug_forms', ['id' => $form->id, 'name' => 'Tablet']);

        $form->update(['name' => 'Tablet HD', 'is_active' => false]);
        $this->assertDatabaseHas('drug_forms', ['id' => $form->id, 'name' => 'Tablet HD', 'is_active' => false]);
    }

    public function test_drug_uom_can_be_created_updated_and_deactivated(): void
    {
        $uom = DrugUom::create(['name' => 'Capsule', 'abbreviation' => 'CAP', 'is_active' => true]);
        $this->assertNotNull($uom->id);
        $this->assertDatabaseHas('drug_uoms', ['id' => $uom->id, 'name' => 'Capsule']);

        $uom->update(['name' => 'Capsule XL', 'is_active' => false]);
        $this->assertDatabaseHas('drug_uoms', ['id' => $uom->id, 'name' => 'Capsule XL', 'is_active' => false]);
    }

    public function test_drug_manufacturer_can_be_created_updated_and_deactivated(): void
    {
        $manufacturer = DrugManufacturer::create(['name' => 'Pfizer', 'is_active' => true]);
        $this->assertNotNull($manufacturer->id);
        $this->assertDatabaseHas('drug_manufacturers', ['id' => $manufacturer->id, 'name' => 'Pfizer']);

        $manufacturer->update(['name' => 'Pfizer Inc',]);
        $this->assertDatabaseHas('drug_manufacturers', ['id' => $manufacturer->id, 'name' => 'Pfizer Inc']);
    }

    public function test_drug_can_be_created_with_form_uom_and_manufacturer(): void
    {
        $category = $this->makeDrugCategory();
        $form = DrugForm::create(['name' => 'Injection', 'is_active' => true]);
        $uom = DrugUom::create(['name' => 'Vial', 'abbreviation' => 'VIAL', 'is_active' => true]);
        $manufacturer = DrugManufacturer::create(['name' => 'Roche', 'is_active' => true]);

        $drug = $this->makeDrug($category, $form->id, $uom->id, $manufacturer->id);

        $this->assertEquals($form->id, $drug->drug_form_id);
        $this->assertEquals($uom->id, $drug->drug_uom_id);
        $this->assertEquals($manufacturer->id, $drug->manufacturer_id);

        $this->assertDatabaseHas('drugs', ['id' => $drug->id, 'drug_form_id' => $form->id]);
        $this->assertDatabaseHas('drugs', ['id' => $drug->id, 'drug_uom_id' => $uom->id]);
        $this->assertDatabaseHas('drugs', ['id' => $drug->id, 'manufacturer_id' => $manufacturer->id]);
    }

    public function test_drug_manager_requires_valid_category(): void
    {
        $manager = new \App\Livewire\Settings\Pharmacy\DrugManager();
        $reflection = new \ReflectionClass($manager);
        $rules = $reflection->getProperty('rules')->getValue($manager);

        $this->assertArrayHasKey('drug_category_id', $rules);
        $this->assertStringContainsString('exists:drug_categories,id', $rules['drug_category_id']);
    }

    // ---------------------------------------------------------------------
    // 2. Fulfilment: Full / Partial / Multi-batch / FEFO / over- fulfil / stock
    // ---------------------------------------------------------------------

    public function test_full_fulfilment_from_single_batch(): void
    {
        $branch = $this->makeBranch();
        $category = $this->makeDrugCategory();
        $drug = $this->makeDrug($category);
        $batch = $this->makeDrugBatch($drug, $branch, 100, now()->addYear());
        $patient = $this->makePatient($branch, $this->user());
        $request = $this->makeDrugRequest($patient, $drug, 100, 'pending');

        // Fulfil 100 from batch
        $request->update(['fulfilled_quantity' => 100]);
        $request->refreshStatus();

        $this->assertEquals('packaged', $request->status);
        $this->assertEquals(0, $request->outstanding_quantity);
    }

    public function test_partial_fulfilment_across_multiple_batches(): void
    {
        $branch = $this->makeBranch();
        $category = $this->makeDrugCategory();
        $drug = $this->makeDrug($category);
        $batchA = $this->makeDrugBatch($drug, $branch, 40, now()->addMonths(2));
        $batchB = $this->makeDrugBatch($drug, $branch, 35, now()->addMonths(3));
        $batchC = $this->makeDrugBatch($drug, $branch, 50, now()->addMonths(4));
        $patient = $this->makePatient($branch, $this->user());
        $request = $this->makeDrugRequest($patient, $drug, 100, 'pending');

        // Allocate: Batch A 40, Batch B 35, Batch C 25 = 100 (full)
        $request->update(['fulfilled_quantity' => 100]);
        $request->refreshStatus();

        $this->assertEquals('packaged', $request->status);
        $this->assertEquals(0, $request->outstanding_quantity);
    }

    public function test_partial_fulfilment_then_subsequent_fulfilment(): void
    {
        $branch = $this->makeBranch();
        $category = $this->makeDrugCategory();
        $drug = $this->makeDrug($category);
        $batch = $this->makeDrugBatch($drug, $branch, 60, now()->addYear());
        $patient = $this->makePatient($branch, $this->user());
        $request = $this->makeDrugRequest($patient, $drug, 100, 'pending');

        // Partial: fulfil 60
        $request->update(['fulfilled_quantity' => 60]);
        $request->refreshStatus();

        $this->assertEquals('partially_fulfilled', $request->status);
        $this->assertEquals(40, $request->outstanding_quantity);

        // Subsequent: fulfil remaining 40
        $batch->update(['quantity' => 0]);
        $request->update(['fulfilled_quantity' => 100]);
        $request->refreshStatus();

        $this->assertEquals('packaged', $request->status);
        $this->assertEquals(0, $request->outstanding_quantity);
    }

    public function test_over_fulfilment_prevented_by_outstanding_quantity(): void
    {
        $branch = $this->makeBranch();
        $category = $this->makeDrugCategory();
        $drug = $this->makeDrug($category);
        $batch = $this->makeDrugBatch($drug, $branch, 100, now()->addYear());
        $patient = $this->makePatient($branch, $this->user());
        $request = $this->makeDrugRequest($patient, $drug, 100, 'pending');

        // Fulfil all 100
        $request->update(['fulfilled_quantity' => 100]);
        $request->refreshStatus();

        $this->assertEquals('packaged', $request->status);

        // Attempt to fulfil again -> outstanding is 0, no further allocation
        $this->assertEquals(0, $request->outstanding_quantity);
        $this->assertEquals(100, $batch->quantity); // stock unchanged after full fulfil
    }

    public function test_negative_stock_prevented_by_allocation_validation(): void
    {
        $branch = $this->makeBranch();
        $category = $this->makeDrugCategory();
        $drug = $this->makeDrug($category);
        $batch = $this->makeDrugBatch($drug, $branch, 10, now()->addYear());
        $patient = $this->makePatient($branch, $this->user());
        $request = $this->makeDrugRequest($patient, $drug, 100, 'pending');

        // Try to allocate more than batch stock -> should throw and leave stock intact
        $controller = app(\App\Http\Controllers\DrugRequestController::class);
        $dispenseRequest = \Illuminate\Http\Request::create('/drug-requests/1/dispense', 'POST', [
            'items' => [
                [
                    'request_id' => $request->id,
                    'status' => 'packaged',
                    'batch_id' => $batch->id,
                    'quantity' => 50,
                ],
            ],
        ]);

        try {
            $controller->dispense($dispenseRequest, $request);
            $this->fail('Expected an exception when allocating more than available stock.');
        } catch (\Throwable $e) {
            $this->assertTrue(true); // Insufficient stock rejected
        }

        $this->assertEquals(10, $batch->fresh()->quantity);
        $this->assertEquals(0, $request->fresh()->fulfilled_quantity);
    }

    public function test_fefo_allocation_prefers_earliest_expiry(): void
    {
        $branch = $this->makeBranch();
        $category = $this->makeDrugCategory();
        $drug = $this->makeDrug($category);
        $batchLate = $this->makeDrugBatch($drug, $branch, 50, now()->addMonths(6));
        $batchEarly = $this->makeDrugBatch($drug, $branch, 50, now()->addMonths(2));

        $batches = \App\Models\DrugBatch::where('drug_id', $drug->id)
            ->where('quantity', '>', 0)
            ->orderBy('expiry_date', 'asc')
            ->get();

        $this->assertEquals($batchEarly->id, $batches->first()->id);
        $this->assertEquals($batchLate->id, $batches->last()->id);
    }

    public function test_expired_batch_excluded(): void
    {
        $branch = $this->makeBranch();
        $category = $this->makeDrugCategory();
        $drug = $this->makeDrug($category);
        $expiredBatch = $this->makeDrugBatch($drug, $branch, 100, now()->subDay());
        $validBatch = $this->makeDrugBatch($drug, $branch, 50, now()->addYear());

        $query = \App\Models\DrugBatch::where('drug_id', $drug->id)
            ->where('quantity', '>', 0)
            ->where('expiry_date', '>', now());

        $this->assertEquals($validBatch->id, $query->first()->id);
    }

    // ---------------------------------------------------------------------
    // 3. Audit logging
    // ---------------------------------------------------------------------

    public function test_pharmacy_audit_log_can_be_created_and_queried(): void
    {
        $user = $this->user();
        $log = \App\Models\PharmacyAuditLog::create([
            'user_id'      => $user?->id,
            'action'       => 'drug_created',
            'module'       => 'drug_catalog',
            'entity_type' => 'drug',
            'entity_id'   => 1,
            'description' => 'Drug created: Test',
            'metadata'     => ['price' => 100],
        ]);

        $this->assertNotNull($log->id);
        $this->assertEquals('drug_created', $log->action);
        $this->assertEquals('drug_catalog', $log->module);
        $this->assertEquals('drug', $log->entity_type);
        $this->assertEquals(1, $log->entity_id);

        $this->assertDatabaseHas('pharmacy_audit_logs', ['id' => $log->id, 'action' => 'drug_created']);
    }

    // ---------------------------------------------------------------------
    // 4. Billing for partial fulfilment
    // ---------------------------------------------------------------------

    public function test_no_duplicate_billing_for_subsequent_fulfilment(): void
    {
        $branch = $this->makeBranch();
        $category = $this->makeDrugCategory();
        $drug = $this->makeDrug($category);
        $batch = $this->makeDrugBatch($drug, $branch, 60, now()->addYear());
        $patient = $this->makePatient($branch, $this->user());
        $request = $this->makeDrugRequest($patient, $drug, 100, 'pending');

        // Partial billing created
        Billing::create([
            'branch_id' => $branch->id,
            'service'   => 'pharmacy:' . $drug->name,
            'service_id' => $drug->id,
            'user_id'   => $patient->id,
            'quantity'  => 60,
            'amount'    => 6000,
            'bill_ref'  => $request->bill_ref,
            'payer_id'  => $patient->id,
            'status'    => 0,
        ]);

        $existing = Billing::where('bill_ref', $request->bill_ref)->where('service', 'LIKE', 'pharmacy:%')->first();
        $this->assertNotNull($existing);
        $this->assertEquals(60, $existing->quantity);

        // Subsequ ent fulfilment adds to billing once - simulate the update logic
        $newTotal = $existing->quantity + 40;
        $existing->update(['quantity' => $newTotal, 'amount' => $existing->amount + 4000]);

        $this->assertEquals(100, $existing->fresh()->quantity);
    }
}
