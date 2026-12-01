<?php

namespace Tests\Feature;

use App\Models\Admission;
use App\Models\Bed;
use App\Models\Branch;
use App\Models\Patient;
use App\Models\User;
use App\Models\Ward;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdmissionRequestTabsTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Branch $branch;
    private Patient $patient;
    private Admission $admission;

    protected function setUp(): void
    {
        parent::setUp();

        $this->branch = Branch::factory()->create(['is_active' => true]);
        $this->user = User::factory()->create();
        $this->user->branches()->attach($this->branch->id);

        $ward = Ward::create(['name' => 'General']);
        $bed = Bed::create([
            'ward_id'   => $ward->id,
            'name'      => 'G-01',
            'price'     => 5000,
            'status'    => 'occupied',
        ]);

        $this->patient = Patient::factory()->create(['branch_id' => $this->branch->id]);
        $this->admission = Admission::create([
            'patient_id'  => $this->patient->id,
            'ward_id'     => $ward->id,
            'bed_id'      => $bed->id,
            'status'      => Admission::STATUS_ADMITTED,
            'admitted_at' => now(),
            'branch_id'   => $this->branch->id,
        ]);
    }

    private function act()
    {
        return $this->actingAs($this->user)
            ->withSession(['active_branch_id' => $this->branch->id]);
    }

    public function test_profile_marks_request_tabs_for_ajax_loading(): void
    {
        $this->act()->get(route('app.admissions.show', $this->admission))
            ->assertOk()
            ->assertSee('data-ajax-tab-url="' . route('app.admissions.requests', [$this->admission, 'lab']) . '"', false)
            ->assertSee('data-ajax-tab-url="' . route('app.admissions.requests', [$this->admission, 'radiology']) . '"', false)
            ->assertSee('data-ajax-tab-url="' . route('app.admissions.requests', [$this->admission, 'pharmacy']) . '"', false)
            ->assertDontSee('No lab requests found.')
            ->assertDontSee('No radiology requests found.')
            ->assertDontSee('No pharmacy requests found.');
    }

    public function test_request_tab_fragments_load_without_leaving_the_profile(): void
    {
        $this->act()->get(route('app.admissions.requests', [$this->admission, 'lab']))
            ->assertOk()
            ->assertSee('Lab Requests')
            ->assertSee('No lab requests found.');

        $this->act()->get(route('app.admissions.requests', [$this->admission, 'radiology']))
            ->assertOk()
            ->assertSee('Radiology Requests')
            ->assertSee('No radiology requests found.');

        $this->act()->get(route('app.admissions.requests', [$this->admission, 'pharmacy']))
            ->assertOk()
            ->assertSee('Pharmacy Requests (Orders)')
            ->assertSee('No pharmacy requests found.');
    }
}
