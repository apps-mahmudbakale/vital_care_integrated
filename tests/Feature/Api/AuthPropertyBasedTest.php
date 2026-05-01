<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AuthPropertyBasedTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Create roles that will be used in tests
        \Spatie\Permission\Models\Role::create(['name' => 'doctor', 'guard_name' => 'web']);
        \Spatie\Permission\Models\Role::create(['name' => 'radiologist', 'guard_name' => 'web']);
        \Spatie\Permission\Models\Role::create(['name' => 'receptionist', 'guard_name' => 'web']);
        \Spatie\Permission\Models\Role::create(['name' => 'radiology-supervisor', 'guard_name' => 'web']);
        \Spatie\Permission\Models\Role::create(['name' => 'patient', 'guard_name' => 'web']);
    }

    // Feature: api-authentication, Property 1: Successful login returns required fields for any valid user
    // **Validates: Requirements 1.1**
    public function test_property_1_random_valid_users_login_and_receive_token_and_user_payload(): void
    {
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            // Generate random user with random role
            $password = Str::random(12);
            $user = User::factory()->create([
                'password' => bcrypt($password),
            ]);
            
            $roles = ['doctor', 'radiologist', 'receptionist', 'radiology-supervisor', 'patient'];
            $randomRole = $roles[array_rand($roles)];
            $user->assignRole($randomRole);

            // Attempt login
            $response = $this->postJson('/api/login', [
                'email' => $user->email,
                'password' => $password,
            ]);

            // Assert response structure and status
            $response->assertStatus(200)
                ->assertJsonStructure([
                    'token',
                    'user' => ['id', 'firstname', 'lastname', 'email', 'roles'],
                ]);

            $json = $response->json();

            // Assert token is non-empty string
            $this->assertIsString($json['token']);
            $this->assertNotEmpty($json['token']);

            // Assert user payload contains correct data
            $this->assertEquals($user->id, $json['user']['id']);
            $this->assertEquals($user->firstname, $json['user']['firstname']);
            $this->assertEquals($user->lastname, $json['user']['lastname']);
            $this->assertEquals($user->email, $json['user']['email']);
            $this->assertIsArray($json['user']['roles']);
            $this->assertContains($randomRole, $json['user']['roles']);

            // Clean up for next iteration
            $user->tokens()->delete();
            $user->delete();
        }
    }

    // Feature: api-authentication, Property 2: Invalid credentials always produce a 422 with errors
    // **Validates: Requirements 1.2**
    public function test_property_2_random_invalid_credential_pairs_return_422_with_errors(): void
    {
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            // Create a user with known password
            $correctPassword = Str::random(12);
            $user = User::factory()->create([
                'password' => bcrypt($correctPassword),
            ]);

            // Generate random invalid credentials (either wrong email or wrong password)
            $useWrongEmail = (bool) random_int(0, 1);
            
            if ($useWrongEmail) {
                // Use non-existent email
                $email = 'nonexistent_' . Str::random(10) . '@example.com';
                $password = $correctPassword;
            } else {
                // Use correct email but wrong password
                $email = $user->email;
                $password = Str::random(12) . '_wrong';
            }

            // Attempt login with invalid credentials
            $response = $this->postJson('/api/login', [
                'email' => $email,
                'password' => $password,
            ]);

            // Assert 422 status and errors field present
            $response->assertStatus(422)
                ->assertJsonStructure(['errors']);

            // Clean up
            $user->delete();
        }
    }

    // Feature: api-authentication, Property 3: Token name matches User-Agent for any header value
    // **Validates: Requirements 1.4**
    public function test_property_3_random_user_agent_strings_become_sanctum_token_name(): void
    {
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            // Generate random user
            $password = Str::random(12);
            $user = User::factory()->create([
                'password' => bcrypt($password),
            ]);
            $user->assignRole('doctor');

            // Randomly test with User-Agent present or absent (10% chance of absent)
            $testAbsent = random_int(1, 10) === 1;
            
            if ($testAbsent) {
                // Test fallback case: absent User-Agent should result in "api-token"
                $expectedTokenName = 'api-token';
                
                $response = $this->withHeaders([
                    'User-Agent' => '',
                ])->postJson('/api/login', [
                    'email' => $user->email,
                    'password' => $password,
                ]);
            } else {
                // Generate random User-Agent string
                $userAgents = [
                    'Mozilla/5.0 (iPhone; CPU iPhone OS 14_0 like Mac OS X)',
                    'MyMobileApp/1.0 (Android 11)',
                    Str::random(20),
                    'CustomClient/' . random_int(1, 100),
                    'API-Client-' . Str::random(10),
                    'PostmanRuntime/7.26.8',
                    'okhttp/4.9.0',
                    'Dart/2.15 (dart:io)',
                ];
                $randomUserAgent = $userAgents[array_rand($userAgents)];
                $expectedTokenName = $randomUserAgent;

                // Login with User-Agent header
                $response = $this->withHeaders([
                    'User-Agent' => $randomUserAgent,
                ])->postJson('/api/login', [
                    'email' => $user->email,
                    'password' => $password,
                ]);
            }

            $response->assertStatus(200);

            // Verify token name matches expected value
            $this->assertDatabaseHas('personal_access_tokens', [
                'tokenable_id' => $user->id,
                'tokenable_type' => 'App\Models\User',
                'name' => $expectedTokenName,
            ]);

            // Clean up
            $user->tokens()->delete();
            $user->delete();
        }
    }

    // Feature: api-authentication, Property 4: Each login issues exactly one new token without revoking existing ones
    // **Validates: Requirements 1.5**
    public function test_property_4_login_with_n_preexisting_tokens_yields_n_plus_1_tokens(): void
    {
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            // Generate random user
            $password = Str::random(12);
            $user = User::factory()->create([
                'password' => bcrypt($password),
            ]);
            $user->assignRole('doctor');

            // Create N random pre-existing tokens (N between 0 and 10)
            $n = random_int(0, 10);
            $preExistingTokens = [];
            
            for ($j = 0; $j < $n; $j++) {
                $tokenName = 'pre-existing-token-' . Str::random(8);
                $token = $user->createToken($tokenName);
                $preExistingTokens[] = [
                    'id' => $token->accessToken->id,
                    'name' => $tokenName,
                ];
            }

            // Verify we have N tokens before login
            $this->assertEquals($n, $user->tokens()->count());

            // Perform login
            $response = $this->postJson('/api/login', [
                'email' => $user->email,
                'password' => $password,
            ]);

            $response->assertStatus(200);
            $json = $response->json();
            $this->assertArrayHasKey('token', $json);

            // Verify we now have exactly N+1 tokens
            $this->assertEquals($n + 1, $user->fresh()->tokens()->count());

            // Verify all N original tokens are still present with same IDs and names
            foreach ($preExistingTokens as $tokenData) {
                $this->assertDatabaseHas('personal_access_tokens', [
                    'id' => $tokenData['id'],
                    'tokenable_id' => $user->id,
                    'name' => $tokenData['name'],
                ]);
            }

            // Verify the new token is different from all existing tokens
            $allTokenIds = array_column($preExistingTokens, 'id');
            $newTokens = $user->fresh()->tokens()->whereNotIn('id', $allTokenIds)->get();
            $this->assertCount(1, $newTokens);
            $this->assertNotContains($newTokens->first()->id, $allTokenIds);

            // Clean up
            $user->tokens()->delete();
            $user->delete();
        }
    }

    // Feature: api-authentication, Property 5: Logout deletes only the current token, leaving others intact
    // **Validates: Requirements 2.1, 2.3**
    public function test_property_5_logout_with_m_tokens_deletes_exactly_the_used_token(): void
    {
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            // Clear authentication state between iterations
            \Illuminate\Support\Facades\Auth::forgetGuards();
            
            // Generate random user
            $user = User::factory()->create();
            $user->assignRole('doctor');

            // Create M tokens (M between 2 and 5)
            $m = random_int(2, 5);
            $tokens = [];
            
            for ($j = 0; $j < $m; $j++) {
                $token = $user->createToken('token-' . $i . '-' . $j);
                $tokens[] = [
                    'id' => $token->accessToken->id,
                    'plain' => $token->plainTextToken,
                ];
            }

            // Verify we have exactly M tokens for this user before logout
            $tokenCountBefore = $user->fresh()->tokens()->count();
            $this->assertEquals($m, $tokenCountBefore, "Iteration $i: Expected $m tokens before logout, got $tokenCountBefore");

            // Pick a random token to use for logout
            $tokenToUse = $tokens[array_rand($tokens)];

            // Perform logout with the selected token
            $response = $this->withHeaders([
                'Authorization' => 'Bearer ' . $tokenToUse['plain'],
            ])->deleteJson('/api/logout');

            $response->assertStatus(200);

            // Verify we now have M-1 tokens for this user
            $tokenCountAfter = $user->fresh()->tokens()->count();
            $this->assertEquals($m - 1, $tokenCountAfter, "Iteration $i: Expected " . ($m - 1) . " tokens after logout, got $tokenCountAfter. Used token ID: {$tokenToUse['id']}");

            // Verify the used token is deleted
            $this->assertDatabaseMissing('personal_access_tokens', [
                'id' => $tokenToUse['id'],
            ]);

            // Verify all other tokens for this user are still present
            foreach ($tokens as $token) {
                if ($token['id'] !== $tokenToUse['id']) {
                    $this->assertDatabaseHas('personal_access_tokens', [
                        'id' => $token['id'],
                        'tokenable_id' => $user->id,
                    ]);
                }
            }

            // Clean up for next iteration
            $user->tokens()->delete();
            $user->delete();
        }
    }

    // Feature: api-authentication, Property 6: Profile response contains all required fields and excludes sensitive ones
    // **Validates: Requirements 3.1, 3.3**
    public function test_property_6_api_me_returns_all_required_fields_and_excludes_sensitive_data(): void
    {
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            // Clear authentication state between iterations
            \Illuminate\Support\Facades\Auth::forgetGuards();
            
            // Generate random user with random roles
            $user = User::factory()->create();
            
            // Assign 1-3 random roles
            $allRoles = ['doctor', 'radiologist', 'receptionist', 'radiology-supervisor', 'patient'];
            $numRoles = random_int(1, 3);
            $assignedRoles = [];
            
            for ($j = 0; $j < $numRoles; $j++) {
                $role = $allRoles[array_rand($allRoles)];
                if (!in_array($role, $assignedRoles)) {
                    $user->assignRole($role);
                    $assignedRoles[] = $role;
                }
            }

            // Create token for authentication
            $token = $user->createToken('test-token');

            // Request /api/me
            $response = $this->withHeaders([
                'Authorization' => 'Bearer ' . $token->plainTextToken,
            ])->getJson('/api/me');

            $response->assertStatus(200)
                ->assertJsonStructure([
                    'id',
                    'firstname',
                    'lastname',
                    'email',
                    'phone',
                    'roles',
                ]);

            $json = $response->json();

            // Verify all required fields are present
            $this->assertEquals($user->id, (int) $json['id']);
            $this->assertEquals($user->firstname, $json['firstname']);
            $this->assertEquals($user->lastname, $json['lastname']);
            $this->assertEquals($user->email, $json['email']);
            $this->assertArrayHasKey('phone', $json);
            $this->assertIsArray($json['roles']);

            // Verify sensitive fields are NOT present
            $this->assertArrayNotHasKey('password', $json);
            $this->assertArrayNotHasKey('remember_token', $json);

            // Clean up
            $user->tokens()->delete();
            $user->delete();
        }
    }

    // Feature: api-authentication, Property 7: All API responses carry Content-Type: application/json
    // **Validates: Requirements 5.3**
    public function test_property_7_all_api_endpoints_return_json_content_type(): void
    {
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            // Clear authentication state between iterations
            \Illuminate\Support\Facades\Auth::forgetGuards();
            
            // Test different scenarios randomly across all three endpoints
            $scenario = random_int(1, 7);

            switch ($scenario) {
                case 1:
                    // Valid login
                    $password = Str::random(12);
                    $user = User::factory()->create(['password' => bcrypt($password)]);
                    $user->assignRole('doctor');
                    
                    $response = $this->postJson('/api/login', [
                        'email' => $user->email,
                        'password' => $password,
                    ]);
                    
                    $user->tokens()->delete();
                    $user->delete();
                    break;

                case 2:
                    // Invalid login (wrong password)
                    $user = User::factory()->create(['password' => bcrypt('correct-password')]);
                    
                    $response = $this->postJson('/api/login', [
                        'email' => $user->email,
                        'password' => 'wrong-password',
                    ]);
                    
                    $user->delete();
                    break;

                case 3:
                    // Invalid login (non-existent email)
                    $response = $this->postJson('/api/login', [
                        'email' => 'nonexistent_' . Str::random(10) . '@example.com',
                        'password' => 'somepassword',
                    ]);
                    break;

                case 4:
                    // Authenticated /api/me
                    $user = User::factory()->create();
                    $user->assignRole('doctor');
                    $token = $user->createToken('test');
                    
                    $response = $this->withHeaders([
                        'Authorization' => 'Bearer ' . $token->plainTextToken,
                    ])->getJson('/api/me');
                    
                    $user->tokens()->delete();
                    $user->delete();
                    break;

                case 5:
                    // Unauthenticated /api/me
                    $response = $this->getJson('/api/me');
                    break;

                case 6:
                    // Authenticated /api/logout
                    $user = User::factory()->create();
                    $user->assignRole('doctor');
                    $token = $user->createToken('test');
                    
                    $response = $this->withHeaders([
                        'Authorization' => 'Bearer ' . $token->plainTextToken,
                    ])->deleteJson('/api/logout');
                    
                    $user->tokens()->delete();
                    $user->delete();
                    break;

                case 7:
                    // Unauthenticated /api/logout
                    $response = $this->deleteJson('/api/logout');
                    break;
            }

            // Assert Content-Type header contains application/json
            $contentType = $response->headers->get('Content-Type');
            $this->assertStringContainsString('application/json', $contentType, 
                "Iteration $i (scenario $scenario): Expected Content-Type to contain 'application/json', got: $contentType");
        }
    }

    // Feature: api-authentication, Property 8: Unauthenticated requests to protected routes always return 401 with a message
    // **Validates: Requirements 2.2, 3.2, 5.1**
    public function test_property_8_unauthenticated_requests_to_protected_routes_return_401_with_message(): void
    {
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            // Randomly test /api/logout or /api/me
            $endpoint = random_int(0, 1) === 0 ? '/api/logout' : '/api/me';
            $method = $endpoint === '/api/logout' ? 'deleteJson' : 'getJson';

            // Make unauthenticated request
            $response = $this->$method($endpoint);

            // Assert 401 status and message field present
            $response->assertStatus(401)
                ->assertJsonStructure(['message']);

            $json = $response->json();
            $this->assertIsString($json['message']);
            $this->assertNotEmpty($json['message']);
        }
    }
}
