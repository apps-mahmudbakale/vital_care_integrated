<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\BranchSettings;
use App\Models\RadiologyCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\FakesOrthanc;
use Tests\TestCase;

class RisOrderControllerStoreTest extends TestCase
{
    use FakesOrthanc, RefreshDatabase;

    protected User $user;

    protected Branch $branch;

    protected RadiologyCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        // Create roles
        \Spatie\Permission\Models\Role::create(['name' => 'radiology-receptionist', 'guard_name' => 'web']);
        \Spatie\Permission\Models\Role::create(['name' => 'radiology-supervisor', 'guard_name' => 'web']);

        // Create a branch with RIS enabled
        $this->branch = Branch::factory()->create();
        BranchSettings::factory()->create([
            'branch_id' => $this->branch->id,
            'ris_mode_enabled' => true,
        ]);

        // Create a radiology category (the order's modality)
        $this->category = RadiologyCategory::factory()->create(['name' => 'X-Ray']);

        // Create a user with radiology-receptionist role
        $this->user = User::factory()->create();
        $this->user->assignRole('radiology-receptionist');
        $this->user->branches()->attach($this->branch->id);
    }

    /**
     * @return array<string, mixed>
     */
    protected function validOrderData(array $overrides = []): array
    {
        return array_merge([
            'subject_name' => 'John Doe',
            'subject_dob' => '1990-01-15',
            'subject_sex' => 'M',
            'subject_phone' => '1234567890',
            'radiology_category_id' => $this->category->id,
            'priority' => 'Routine',
            'referring_clinician' => 'Dr. Smith',
            'referring_facility' => 'City Hospital',
            'clinical_indication' => 'Chest pain evaluation',
            'dicom_file' => $this->dicomFile(),
        ], $overrides);
    }

    public function test_store_creates_order_with_valid_data()
    {
        $this->fakeOrthanc();

        $response = $this->actingAs($this->user)
            ->withSession(['active_branch_id' => $this->branch->id])
            ->post(route('app.ris.orders.store'), $this->validOrderData());

        $response->assertRedirect();
        $this->assertDatabaseHas('ris_orders', [
            'subject_name' => 'John Doe',
            'priority' => 'Routine',
            'status' => 'Pending',
            'branch_id' => $this->branch->id,
        ]);
    }

    public function test_store_uploads_study_and_links_study_instance_uid()
    {
        $this->fakeOrthanc();

        $this->actingAs($this->user)
            ->withSession(['active_branch_id' => $this->branch->id])
            ->post(route('app.ris.orders.store'), $this->validOrderData())
            ->assertRedirect();

        $this->assertDatabaseHas('ris_orders', [
            'subject_name' => 'John Doe',
            'study_instance_uid' => $this->studyInstanceUid,
        ]);
    }

    public function test_store_requires_subject_name()
    {
        $this->actingAs($this->user)
            ->withSession(['active_branch_id' => $this->branch->id])
            ->post(route('app.ris.orders.store'), $this->validOrderData(['subject_name' => null]))
            ->assertSessionHasErrors('subject_name');
    }

    public function test_store_requires_radiology_category_id()
    {
        $this->actingAs($this->user)
            ->withSession(['active_branch_id' => $this->branch->id])
            ->post(route('app.ris.orders.store'), $this->validOrderData(['radiology_category_id' => null]))
            ->assertSessionHasErrors('radiology_category_id');
    }

    public function test_store_requires_priority()
    {
        $this->actingAs($this->user)
            ->withSession(['active_branch_id' => $this->branch->id])
            ->post(route('app.ris.orders.store'), $this->validOrderData(['priority' => null]))
            ->assertSessionHasErrors('priority');
    }

    public function test_store_validates_priority_enum()
    {
        $this->actingAs($this->user)
            ->withSession(['active_branch_id' => $this->branch->id])
            ->post(route('app.ris.orders.store'), $this->validOrderData(['priority' => 'InvalidPriority']))
            ->assertSessionHasErrors('priority');
    }

    public function test_store_requires_dicom_file()
    {
        $this->actingAs($this->user)
            ->withSession(['active_branch_id' => $this->branch->id])
            ->post(route('app.ris.orders.store'), $this->validOrderData(['dicom_file' => null]))
            ->assertSessionHasErrors('dicom_file');

        $this->assertDatabaseMissing('ris_orders', ['subject_name' => 'John Doe']);
    }

    public function test_store_rejects_non_dicom_file()
    {
        $this->actingAs($this->user)
            ->withSession(['active_branch_id' => $this->branch->id])
            ->post(route('app.ris.orders.store'), $this->validOrderData([
                'dicom_file' => \Illuminate\Http\UploadedFile::fake()->create('report.pdf', 16, 'application/pdf'),
            ]))
            ->assertSessionHasErrors('dicom_file');

        $this->assertDatabaseMissing('ris_orders', ['subject_name' => 'John Doe']);
    }

    public function test_store_rolls_back_the_order_when_orthanc_rejects_the_upload()
    {
        $this->fakeOrthancUploadFailure();

        $this->actingAs($this->user)
            ->withSession(['active_branch_id' => $this->branch->id])
            ->post(route('app.ris.orders.store'), $this->validOrderData())
            ->assertSessionHasErrors('dicom_file');

        $this->assertDatabaseMissing('ris_orders', ['subject_name' => 'John Doe']);
    }

    public function test_store_rolls_back_the_order_when_orthanc_is_unreachable()
    {
        $this->fakeOrthancUnreachable();

        $this->actingAs($this->user)
            ->withSession(['active_branch_id' => $this->branch->id])
            ->post(route('app.ris.orders.store'), $this->validOrderData())
            ->assertSessionHasErrors('dicom_file');

        $this->assertDatabaseMissing('ris_orders', ['subject_name' => 'John Doe']);
    }

    public function test_store_rolls_back_when_orthanc_returns_no_study_instance_uid()
    {
        $this->fakeOrthancWithoutStudyInstanceUid();

        $this->actingAs($this->user)
            ->withSession(['active_branch_id' => $this->branch->id])
            ->post(route('app.ris.orders.store'), $this->validOrderData())
            ->assertSessionHasErrors('dicom_file');

        $this->assertDatabaseMissing('ris_orders', ['subject_name' => 'John Doe']);
    }

    public function test_store_enforces_rbac()
    {
        // A supervisor can reach the route but is not permitted to create orders
        $unauthorizedUser = User::factory()->create();
        $unauthorizedUser->assignRole('radiology-supervisor');
        $unauthorizedUser->branches()->attach($this->branch->id);

        $this->actingAs($unauthorizedUser)
            ->withSession(['active_branch_id' => $this->branch->id])
            ->post(route('app.ris.orders.store'), $this->validOrderData())
            ->assertStatus(403);

        $this->assertDatabaseMissing('ris_orders', ['subject_name' => 'John Doe']);
    }
}
