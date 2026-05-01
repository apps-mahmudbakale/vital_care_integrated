<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthMeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Create roles
        \Spatie\Permission\Models\Role::create(['name' => 'doctor', 'guard_name' => 'web']);
    }

    public function test_unauthenticated_get_me_returns_401_with_message(): void
    {
        $response = $this->getJson('/api/me');

        $response->assertStatus(401)
            ->assertJsonStructure([
                'message',
            ]);
    }

    public function test_authenticated_get_me_returns_correct_user_fields(): void
    {
        $user = User::factory()->create([
            'firstname' => 'Jane',
            'lastname' => 'Doe',
            'email' => 'jane@example.com',
            'phone' => '+2348012345678',
        ]);
        $user->assignRole('doctor');

        // Create a token for the user
        $token = $user->createToken('test-token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/me');

        $response->assertStatus(200)
            ->assertJson([
                'id' => $user->id,
                'firstname' => 'Jane',
                'lastname' => 'Doe',
                'email' => 'jane@example.com',
                'phone' => '+2348012345678',
                'roles' => ['doctor'],
            ])
            ->assertJsonMissing([
                'password',
                'remember_token',
            ]);
    }
}
