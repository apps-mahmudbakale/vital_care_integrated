<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\BranchSettings;
use App\Models\Patient;
use App\Models\RadiologyRequest;
use App\Models\RadiologyTest;
use App\Models\RisOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\FakesOrthanc;
use Tests\TestCase;

class DicomUploadEndpointTest extends TestCase
{
    use FakesOrthanc, RefreshDatabase;

    /**
     * RadiologyRequest has no factory, so build the minimum viable row.
     */
    protected function radiologyRequest(): RadiologyRequest
    {
        $branch = Branch::factory()->create();
        BranchSettings::factory()->create([
            'branch_id' => $branch->id,
            'ris_mode_enabled' => true,
        ]);

        return RadiologyRequest::create([
            'patient_id' => Patient::factory()->create()->id,
            'radiology_test_id' => RadiologyTest::factory()->create()->id,
            'user_id' => User::factory()->create()->id,
            'request_ref' => 'RQ-'.uniqid(),
            'status' => 'Pending',
            'branch_id' => $branch->id,
        ]);
    }

    public function test_upload_links_study_to_a_radiology_request()
    {
        $this->fakeOrthanc();

        $radiologyRequest = $this->radiologyRequest();

        $response = $this->postJson(route('api.dicom.upload'), [
            'dicom_file' => $this->dicomFile(),
            'radiology_request_id' => $radiologyRequest->id,
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('study_instance_uid', $this->studyInstanceUid)
            ->assertJsonPath('patient_id', 'HN-000123');

        $this->assertDatabaseHas('radiology_requests', [
            'id' => $radiologyRequest->id,
            'study_instance_uid' => $this->studyInstanceUid,
        ]);
    }

    public function test_upload_links_study_to_a_ris_order()
    {
        $this->fakeOrthanc();

        $risOrder = RisOrder::factory()->create();

        $this->postJson(route('api.dicom.upload'), [
            'dicom_file' => $this->dicomFile(),
            'ris_order_id' => $risOrder->id,
        ])->assertOk()->assertJsonPath('success', true);

        $this->assertDatabaseHas('ris_orders', [
            'id' => $risOrder->id,
            'study_instance_uid' => $this->studyInstanceUid,
        ]);
    }

    public function test_upload_requires_a_file()
    {
        $this->fakeOrthanc();

        $this->postJson(route('api.dicom.upload'), [])
            ->assertStatus(422)
            ->assertJsonValidationErrors('dicom_file');
    }

    public function test_upload_returns_503_when_orthanc_is_not_configured()
    {
        config(['orthanc.url' => '']);

        $this->postJson(route('api.dicom.upload'), ['dicom_file' => $this->dicomFile()])
            ->assertStatus(503)
            ->assertJsonPath('success', false);
    }

    public function test_upload_returns_500_when_orthanc_rejects_the_study()
    {
        $this->fakeOrthancUploadFailure();

        $this->postJson(route('api.dicom.upload'), ['dicom_file' => $this->dicomFile()])
            ->assertStatus(500)
            ->assertJsonPath('success', false);
    }

    public function test_status_reports_online_when_orthanc_responds()
    {
        config(['orthanc.url' => $this->orthancUrl]);

        \Illuminate\Support\Facades\Http::fake([
            $this->orthancUrl.'/system' => \Illuminate\Support\Facades\Http::response(['Version' => '1.12']),
        ]);

        $this->getJson(route('api.dicom.status'))
            ->assertOk()
            ->assertJsonPath('status', 'online');
    }

    public function test_status_reports_offline_when_orthanc_is_unreachable()
    {
        $this->fakeOrthancUnreachable();

        $this->getJson(route('api.dicom.status'))
            ->assertStatus(503)
            ->assertJsonPath('status', 'offline');
    }
}
