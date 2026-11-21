<?php

namespace Tests\Feature\Dialysis;

use App\Livewire\Dialysis\SessionList;
use App\Livewire\Settings\DialysisManager;
use App\Models\Branch;
use App\Models\Dialysis;
use App\Models\DialysisSession;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PermissionsTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branch;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach ([
            'read-dialysis', 'create-dialysis', 'update-dialysis', 'delete-dialysis',
            'read-settings', 'update-settings',
        ] as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $this->branch = Branch::factory()->create(['is_active' => true]);
        session(['active_branch_id' => $this->branch->id]);
    }

    private function makeSession(array $overrides = []): DialysisSession
    {
        $patient = Patient::factory()->create(['branch_id' => $this->branch->id]);
        $dialysis = Dialysis::factory()->create();

        return DialysisSession::factory()->create(array_merge([
            'branch_id' => $this->branch->id,
            'patient_id' => $patient->id,
            'dialysis_id' => $dialysis->id,
            'user_id' => null,
        ], $overrides));
    }

    private function userWith(array $permissions): User
    {
        $user = User::factory()->create();
        $user->branches()->attach($this->branch);

        foreach ($permissions as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }

        $this->actingAs($user);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user;
    }

    public function test_dialysis_routes_require_the_matching_permission(): void
    {
        $this->userWith(['read-dialysis']);

        $session = $this->makeSession();

        $this->get(route('app.dialysis.index'))->assertOk();
        $this->get(route('app.dialysis.show', $session))->assertOk();

        $this->post(route('app.dialysis.store'), [])->assertForbidden();
        $this->post(route('app.dialysis.start', $session))->assertForbidden();
        $this->post(route('app.dialysis.complete', $session), [])->assertForbidden();
        $this->post(route('app.dialysis.cancel', $session))->assertForbidden();
        $this->post(route('app.dialysis.room', $session), [])->assertForbidden();
        $this->delete(route('app.dialysis.destroy', $session))->assertForbidden();
    }

    public function test_a_user_without_read_permission_cannot_open_the_list(): void
    {
        $this->userWith([]);

        $this->get(route('app.dialysis.index'))->assertForbidden();
    }

    public function test_list_component_scheduling_requires_create_permission(): void
    {
        $this->userWith(['read-dialysis', 'update-dialysis']);

        Livewire::test(SessionList::class)
            ->call('openNewForm')
            ->assertForbidden();
    }

    public function test_profile_renders_when_the_assigned_user_has_been_deleted(): void
    {
        $this->userWith(['read-dialysis']);

        $session = $this->makeSession(['user_id' => null]);

        $this->get(route('app.dialysis.show', $session))->assertOk();
    }

    public function test_catalog_type_with_sessions_cannot_be_deleted(): void
    {
        $this->userWith(['read-settings', 'update-settings']);

        $dialysis = Dialysis::factory()->create();
        $this->makeSession(['dialysis_id' => $dialysis->id]);

        Livewire::test(DialysisManager::class)
            ->call('delete', $dialysis->id);

        $this->assertDatabaseHas('dialysis', ['id' => $dialysis->id]);
    }
}
