<?php

namespace Tests\Feature\Antenatal;

use App\Http\Controllers\CheckInController;
use App\Models\AntenatalEnrollment;
use App\Models\AntenatalVisit;
use App\Models\Branch;
use App\Models\CheckIn;
use App\Models\Drug;
use App\Models\DrugCategory;
use App\Models\HmoPlan;
use App\Models\ICD10;
use App\Models\LabCategory;
use App\Models\LabTest;
use App\Models\Patient;
use App\Models\RadiologyCategory;
use App\Models\RadiologyTest;
use App\Models\User;
use App\Models\VitalReference;
use App\Services\ChartingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ChartingServiceTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branch;
    private User $staff;
    private Patient $patient;
    private LabTest $labTest;
    private RadiologyTest $radiologyTest;
    private Drug $drug;
    private ICD10 $icd;
    private VitalReference $vitalReference;

    protected function setUp(): void
    {
        parent::setUp();

        $this->branch = Branch::factory()->create();
        session(['active_branch_id' => $this->branch->id]);

        $this->staff = User::factory()->create();
        $this->actingAs($this->staff);

        $this->patient = Patient::factory()->create(['branch_id' => $this->branch->id]);

        HmoPlan::factory()->selfPay()->create(['name' => 'Self Pay']);

        $this->labTest = LabTest::create([
            'lab_category_id' => LabCategory::create(['name' => 'ANC Labs ' . uniqid()])->id,
            'name' => 'Full Blood Count ' . uniqid(),
            'price' => 500,
        ]);
        $this->radiologyTest = RadiologyTest::create([
            'radiology_category_id' => RadiologyCategory::create(['name' => 'ANC Scan ' . uniqid()])->id,
            'name' => 'Obstetric Ultrasound ' . uniqid(),
            'price' => 2500,
        ]);
        $this->drug = Drug::create([
            'drug_category_id' => DrugCategory::create(['name' => 'ANC Drugs ' . uniqid()])->id,
            'name' => 'Folic Acid ' . uniqid(),
            'price' => 200,
            'threshold' => 10,
            'is_active' => true,
        ]);
        $this->icd = ICD10::create([
            'name' => 'Antenatal observation',
            'number' => 'Z34' . random_int(10, 99),
            'group' => 'Pregnancy',
        ]);
        $this->vitalReference = VitalReference::firstOrFail();
    }

    private function payload(): array
    {
        return [
            'presenting_complaint' => '<p>Pelvic discomfort</p>',
            'treatment_plan' => '<p>Review in two weeks</p>',
            'vitalsData' => [$this->vitalReference->id => '37.0'],
            'diagnoses' => [[
                'icd_10_id' => $this->icd->id,
                'notes' => 'Observed',
                'status' => 'provisional',
            ]],
            'investigations' => [
                [
                    'type' => 'lab',
                    'id' => $this->labTest->id,
                    'notes' => 'FBC',
                    'priority' => 'Regular',
                    'status' => 'Pending',
                ],
                [
                    'type' => 'radiology',
                    'id' => $this->radiologyTest->id,
                    'notes' => 'USG',
                    'priority' => 'Regular',
                    'status' => 'Pending',
                ],
            ],
            'prescriptions' => [[
                'drug_id' => $this->drug->id,
                'dosage' => '1 tablet',
                'frequency' => 'BD',
                'duration' => '5',
                'duration_unit' => 'days',
                'notes' => 'After meals',
            ]],
            'procedures' => [],
        ];
    }

    private function rowSnapshot(string $table, array $exclude): array
    {
        return DB::table($table)
            ->orderBy('id')
            ->get()
            ->map(fn ($row) => Arr::except((array) $row, $exclude))
            ->values()
            ->all();
    }

    private function orderSnapshot(): array
    {
        $common = ['id', 'created_at', 'updated_at', 'check_in_id', 'antenatal_enrollment_id', 'antenatal_visit_id'];

        return [
            'vitals' => $this->rowSnapshot('vital_readings', $common),
            'diagnoses' => $this->rowSnapshot('diagnoses', $common),
            'lab_requests' => $this->rowSnapshot('lab_requests', $common),
            'radiology_requests' => $this->rowSnapshot('radiology_requests', $common),
            'drug_requests' => $this->rowSnapshot('drug_requests', $common),
            'billing' => $this->rowSnapshot('billings', ['id', 'created_at', 'updated_at']),
        ];
    }

    private function clearChartRows(): void
    {
        foreach (['vital_readings', 'diagnoses', 'lab_requests', 'radiology_requests', 'drug_requests', 'billings'] as $table) {
            DB::table($table)->delete();
        }
    }

    public function test_legacy_controller_and_antenatal_visit_produce_equivalent_orders_and_bills(): void
    {
        $payload = $this->payload();
        $checkIn = CheckIn::create([
            'patient_id' => $this->patient->id,
            'check_in_date' => now()->toDateString(),
            'branch_id' => $this->branch->id,
        ]);

        // Old path: the HTTP controller delegates to the extracted service.
        $request = Request::create('/chart', 'POST', $payload);
        $request->headers->set('referer', '/chart');
        app()->instance('request', $request);
        app(CheckInController::class)->storeCharting($request, $checkIn);

        $legacySnapshot = $this->orderSnapshot();
        $legacyRef = DB::table('billings')->value('bill_ref');

        $this->assertNotNull($legacyRef);
        $this->assertSame('completed', $checkIn->fresh()->status);

        $this->clearChartRows();

        // New path: the same payload charted against an antenatal visit.
        $enrollment = AntenatalEnrollment::factory()->create([
            'patient_id' => $this->patient->id,
            'branch_id' => $this->branch->id,
        ]);
        $visit = AntenatalVisit::factory()->create([
            'antenatal_enrollment_id' => $enrollment->id,
            'patient_id' => $this->patient->id,
            'branch_id' => $this->branch->id,
        ]);

        app(ChartingService::class)->store($visit, $payload, $enrollment, $legacyRef);

        $this->assertSame($legacySnapshot, $this->orderSnapshot());
    }

    public function test_antenatal_charting_tags_orders_and_completes_the_visit(): void
    {
        $enrollment = AntenatalEnrollment::factory()->create([
            'patient_id' => $this->patient->id,
            'branch_id' => $this->branch->id,
        ]);
        $visit = AntenatalVisit::factory()->create([
            'antenatal_enrollment_id' => $enrollment->id,
            'patient_id' => $this->patient->id,
            'branch_id' => $this->branch->id,
        ]);

        $counts = app(ChartingService::class)->store(
            $visit,
            $this->payload(),
            $enrollment,
            'ANC-VISIT-REF-1'
        );

        $this->assertSame(1, $counts['vitals']);
        $this->assertSame(1, $counts['diagnoses']);
        $this->assertSame(1, $counts['lab_requests']);
        $this->assertSame(1, $counts['radiology_requests']);
        $this->assertSame(1, $counts['drug_requests']);
        $this->assertSame(0, $counts['procedures']);

        $visit->refresh();
        $this->assertSame(AntenatalVisit::STATUS_COMPLETED, $visit->status);
        $this->assertSame('<p>Pelvic discomfort</p>', $visit->complaint);
        $this->assertSame('<p>Review in two weeks</p>', $visit->plan);

        $this->assertCount(1, $visit->vitals);
        $this->assertCount(1, $visit->diagnoses);
        $this->assertCount(1, $visit->labRequests);
        $this->assertCount(1, $visit->radiologyRequests);
        $this->assertCount(1, $visit->drugRequests);

        foreach ([$visit->vitals->first(), $visit->diagnoses->first(), $visit->labRequests->first(),
                  $visit->radiologyRequests->first(), $visit->drugRequests->first()] as $row) {
            $this->assertSame($enrollment->id, $row->antenatal_enrollment_id);
            $this->assertSame($visit->id, $row->antenatal_visit_id);
            $this->assertNull($row->check_in_id);
        }

        $this->assertSame(0, DB::table('procedure_orders')->count());
    }
}
