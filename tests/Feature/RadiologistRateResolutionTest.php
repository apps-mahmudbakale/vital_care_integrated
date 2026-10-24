<?php

namespace Tests\Feature;

use App\Models\RadiologistProfile;
use App\Models\RadiologyCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A reported study's earning amount is resolved in one place,
 * RadiologistProfile::getRateForCategory(): the category-specific rate wins,
 * and the radiologist's default rate is the fallback.
 */
class RadiologistRateResolutionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private $branch;

    protected function setUp(): void
    {
        parent::setUp();

        \Spatie\Permission\Models\Role::create(['name' => 'radiologist', 'guard_name' => 'web']);

        $this->admin = User::factory()->create();
        $this->branch = \App\Models\Branch::factory()->create();
        $this->admin->branches()->attach($this->branch->id);
    }

    private function profile(array $attributes = []): RadiologistProfile
    {
        return RadiologistProfile::factory()->create($attributes + ['is_active' => true]);
    }

    // --- shared resolver -------------------------------------------------

    public function test_resolver_prefers_the_category_rate(): void
    {
        $category = RadiologyCategory::factory()->create();
        $profile = $this->profile(['rate_per_report' => 90]);

        $profile->categoryRates()->create([
            'radiology_category_id' => $category->id,
            'rate_per_report' => 150,
        ]);

        $this->assertSame(150.0, $profile->getRateForCategory($category->id));
    }

    public function test_resolver_falls_back_to_the_default_rate(): void
    {
        $profile = $this->profile(['rate_per_report' => 90]);

        $this->assertSame(90.0, $profile->getRateForCategory(RadiologyCategory::factory()->create()->id));
        $this->assertSame(90.0, $profile->getRateForCategory(null), 'A study with no category must still resolve.');
    }

    public function test_resolver_returns_null_when_nothing_is_priced(): void
    {
        $profile = $this->profile(['rate_per_report' => null]);

        $this->assertNull($profile->getRateForCategory(RadiologyCategory::factory()->create()->id));
    }

    public function test_resolver_treats_a_zero_rate_as_unrated(): void
    {
        $profile = $this->profile(['rate_per_report' => 0]);

        $this->assertNull($profile->getRateForCategory(null), 'A zero default is a missing price, not a free study.');
    }

    // --- admin form persists the default rate ----------------------------

    public function test_default_rate_can_be_saved_from_the_edit_form(): void
    {
        $profile = $this->profile(['rate_per_report' => null]);

        $this->actingAs($this->admin)
            ->withSession(['active_branch_id' => $this->branch->id])
            ->put(route('app.radiologists.update', $profile), [
                'license_number' => 'LIC-1',
                'specialization' => 'Diagnostic',
                'rate_per_report' => 1200,
            ])
            ->assertRedirect(route('app.radiologists.index'));

        $this->assertEquals(1200, (float) $profile->fresh()->rate_per_report);
    }

    public function test_default_rate_rejects_negative_values(): void
    {
        $profile = $this->profile(['rate_per_report' => 100]);

        $this->actingAs($this->admin)
            ->withSession(['active_branch_id' => $this->branch->id])
            ->put(route('app.radiologists.update', $profile), [
                'rate_per_report' => -5,
            ])
            ->assertSessionHasErrors('rate_per_report');

        $this->assertEquals(100, (float) $profile->fresh()->rate_per_report);
    }

    // --- legacy radiology-requests path uses the same resolution ----------

    // The legacy radiology-requests earnings path has been retired. Standalone RIS
    // is the single source of study earnings, and every earning now resolves
    // through RadiologistProfile::getRateForCategory() on the RIS path.
}
