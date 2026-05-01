<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthLogoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Create roles
        \Spatie\Permission\Models\Role::create(['name' => 'doctor', 'guard_name' => 'web']);
    }

    public function test_unauthenticated_delete_logout_returns_401_with_message(): void
    {
        $response = $this->deleteJson('/api/logout');

        $response->assertStatus(401)
            ->assertJsonStructure([
                'message',
            ]);
    }
}
