<?php

namespace Tests\Feature;

use App\Models\RisOrder;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RisPatientLinkageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Create roles
        \Spatie\Permission\Models\Role::create(['name' => 'receptionist', 'guard_name' => 'web']);
    }

    // Feature: standalone-ris, Property 14: Patient linkage stores patient_id and preserves demographics
    public function test_patient_linkage_stores_patient_id_and_preserves_demographics(): void
    {
        // Create a receptionist user
        $receptionist = User::factory()->create();
        $receptionist->assignRole('receptionist');

        // Create a branch and set it as active
        $branch = \App\Models\Branch::factory()->create();
        $receptionist->branches()->attach($branch->id);

        // Link a patient to 100 orders
        foreach (range(1, 100) as $_) {
            $order = RisOrder::factory()->create([
                'branch_id' => $branch->id,
                'patient_id' => null,
            ]);

            // Store original demographics
            $originalName = $order->subject_name;
            $originalDob = $order->subject_dob;
            $originalSex = $order->subject_sex;
            $originalPhone = $order->subject_phone;

            // Create a patient
            $patient = Patient::factory()->create();

            // Link the patient to the order
            $response = $this->actingAs($receptionist)
                ->withSession(['active_branch_id' => $branch->id])
                ->post(route('app.ris.orders.link-patient', $order), [
                    'patient_id' => $patient->id,
                ]);

            // Verify the linkage succeeded
            $this->assertTrue($response->status() < 400, 'Expected patient linkage to succeed');

            // Verify patient_id is set
            $order->refresh();
            $this->assertEquals($patient->id, $order->patient_id, 'Expected patient_id to be set');

            // Verify demographics are preserved
            $this->assertEquals($originalName, $order->subject_name, 'Expected subject_name to be preserved');
            $this->assertEquals($originalDob, $order->subject_dob, 'Expected subject_dob to be preserved');
            $this->assertEquals($originalSex, $order->subject_sex, 'Expected subject_sex to be preserved');
            $this->assertEquals($originalPhone, $order->subject_phone, 'Expected subject_phone to be preserved');
        }
    }
}
