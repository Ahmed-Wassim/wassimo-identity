<?php

namespace Tests\Feature\Auth;

use App\Http\Resources\AuthTokenResource;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_registration_assigns_the_customer_role(): void
    {
        $response = $this->postJson('/v1/auth/register', [
            'email' => 'new@example.com',
            'password' => 'password123',
        ]);

        $response->assertCreated()
            ->assertJsonPath('user.email', 'new@example.com')
            ->assertJsonPath('user.roles.0', 'customer');

        $user = User::where('email', 'new@example.com')->firstOrFail();
        $this->assertTrue($user->hasRole('customer'));
        $this->assertTrue($user->hasPermissionTo('catalog.read'));
    }

    public function test_duplicate_registration_returns_409(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->postJson('/v1/auth/register', [
            'email' => 'taken@example.com',
            'password' => 'password123',
        ])->assertStatus(409)
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertJsonPath('type', 'about:blank')
            ->assertJsonPath('status', 409)
            ->assertJsonPath('detail', 'email already registered');
    }

    public function test_login_returns_a_pair_with_session_bound_claims(): void
    {
        $user = $this->customer();

        $response = $this->postJson('/v1/auth/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJsonStructure([
                'access_token',
                'refresh_token',
                'token_type',
                'access_token_expires_at',
                'refresh_token_expires_at',
                'session_id',
                'user' => ['id', 'email', 'roles', 'permissions'],
            ]);

        $response->assertJsonPath('user.id', $user->id);

        $claims = $this->decodePayload($response->json('access_token'));

        $this->assertSame('wassimo-identity', $claims['iss']);
        $this->assertSame('wassimo-gateway', $claims['aud']);
        $this->assertSame((string) $user->id, $claims['sub']);
        $this->assertSame($response->json('session_id'), (int) $claims['sid']);
        $this->assertArrayNotHasKey('device', $claims);
        $this->assertContains('customer', $claims['roles']);
        $this->assertArrayHasKey('nbf', $claims);
        $this->assertArrayHasKey('jti', $claims);
    }

    public function test_login_returns_the_same_error_for_unknown_email_and_wrong_password(): void
    {
        $user = $this->customer();

        $wrongPassword = $this->postJson('/v1/auth/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertUnauthorized();

        $unknownEmail = $this->postJson('/v1/auth/login', [
            'email' => 'unknown@example.com',
            'password' => 'password',
        ])->assertUnauthorized();

        $this->assertSame($wrongPassword->json(), $unknownEmail->json());
    }

    public function test_auth_token_resource_returns_a_flat_payload_with_a_formatted_user(): void
    {
        $user = $this->customer();

        $response = AuthTokenResource::make([
            'access_token' => 'signed-access-token',
            'refresh_token' => 'opaque-refresh-token',
            'token_type' => 'Bearer',
            'access_token_expires_at' => '2026-12-08T19:45:00+00:00',
            'refresh_token_expires_at' => '2027-01-07T19:30:00+00:00',
            'session_id' => 42,
            'user' => $user,
        ])->response()->getData(true);

        $this->assertSame('signed-access-token', $response['access_token']);
        $this->assertSame('opaque-refresh-token', $response['refresh_token']);
        $this->assertSame(42, $response['session_id']);
        $this->assertSame($user->id, $response['user']['id']);
        $this->assertSame($user->email, $response['user']['email']);
        $this->assertArrayNotHasKey('data', $response);
    }

    public function test_me_requires_a_valid_bearer_token(): void
    {
        $this->getJson('/v1/auth/me')->assertUnauthorized();
        $this->getJson('/v1/auth/me', ['Authorization' => 'Bearer not-a-jwt'])->assertUnauthorized();
    }

    public function test_me_returns_the_authenticated_user(): void
    {
        $user = $this->customer();
        $token = $this->tokenFor($user);

        $this->getJson('/v1/auth/me', ['Authorization' => 'Bearer '.$token])
            ->assertOk()
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('user.roles.0', 'customer');
    }

    public function test_refresh_rotates_the_token(): void
    {
        $user = $this->customer();
        $tokens = $this->login($user);

        $response = $this->postJson('/v1/auth/refresh', [
            'refresh_token' => $tokens['refresh_token'],
        ]);

        $response->assertOk()
            ->assertJsonStructure([
                'access_token',
                'refresh_token',
                'token_type',
                'access_token_expires_at',
                'refresh_token_expires_at',
                'session_id',
                'user' => ['id', 'email', 'roles', 'permissions'],
            ]);

        $this->assertNotSame($tokens['refresh_token'], $response->json('refresh_token'));
        $this->assertSame($tokens['session_id'], $response->json('session_id'));

        // The new refresh token works.
        $this->postJson('/v1/auth/refresh', [
            'refresh_token' => $response->json('refresh_token'),
        ])->assertOk();
    }

    public function test_reusing_an_exchanged_refresh_token_revokes_the_session(): void
    {
        $user = $this->customer();
        $tokens = $this->login($user);

        $rotated = $this->postJson('/v1/auth/refresh', [
            'refresh_token' => $tokens['refresh_token'],
        ])->json('refresh_token');

        // Replay of the old token is rejected...
        $this->postJson('/v1/auth/refresh', [
            'refresh_token' => $tokens['refresh_token'],
        ])->assertUnauthorized();

        // ...and the whole session dies, including the token the thief did not see.
        $this->postJson('/v1/auth/refresh', [
            'refresh_token' => $rotated,
        ])->assertUnauthorized();
    }

    public function test_logout_revokes_only_the_calling_session(): void
    {
        $user = $this->customer();
        $first = $this->login($user);
        $second = $this->login($user);

        $this->postJson('/v1/auth/logout', [], [
            'Authorization' => 'Bearer '.$first['access_token'],
        ])->assertNoContent();

        $this->postJson('/v1/auth/refresh', [
            'refresh_token' => $first['refresh_token'],
        ])->assertUnauthorized();

        $this->postJson('/v1/auth/refresh', [
            'refresh_token' => $second['refresh_token'],
        ])->assertOk();
    }

    public function test_token_list_marks_the_calling_session_as_current(): void
    {
        $user = $this->customer();
        $first = $this->login($user);
        $second = $this->login($user);

        $response = $this->getJson('/v1/auth/tokens', [
            'Authorization' => 'Bearer '.$second['access_token'],
        ]);

        $response->assertOk();

        $current = collect($response->json('tokens'))->firstWhere('current', true);

        $this->assertNotNull($current);
        $this->assertSame($second['session_id'], $current['id']);
        $this->assertArrayNotHasKey('name', $current);
        $this->assertCount(2, $response->json('tokens'));
        $this->assertNotSame($first['session_id'], $current['id']);
    }

    public function test_deleting_another_users_session_is_forbidden(): void
    {
        $owner = $this->customer();
        $intruder = $this->customer();
        $ownerTokens = $this->login($owner);

        $this->deleteJson('/v1/auth/tokens/'.$ownerTokens['session_id'], [], [
            'Authorization' => 'Bearer '.$this->tokenFor($intruder),
        ])->assertForbidden();
    }

    public function test_password_change_revokes_other_sessions_but_keeps_the_caller(): void
    {
        $user = $this->customer();
        $current = $this->login($user);
        $other = $this->login($user);

        $this->postJson('/v1/auth/password/change', [
            'current_password' => 'password',
            'password' => 'new-password-123',
        ], [
            'Authorization' => 'Bearer '.$current['access_token'],
        ])->assertNoContent();

        $this->postJson('/v1/auth/refresh', [
            'refresh_token' => $other['refresh_token'],
        ])->assertUnauthorized();

        $this->postJson('/v1/auth/refresh', [
            'refresh_token' => $current['refresh_token'],
        ])->assertOk();
    }

    public function test_validation_errors_use_problem_details(): void
    {
        $this->postJson('/v1/auth/register', [])
            ->assertStatus(422)
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertJsonPath('status', 422)
            ->assertJsonStructure(['type', 'title', 'status', 'detail', 'errors']);
    }

    public function test_login_is_rate_limited_per_email(): void
    {
        $user = $this->customer();

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/v1/auth/login', [
                'email' => $user->email,
                'password' => 'wrong-password',
            ])->assertUnauthorized();
        }

        $this->postJson('/v1/auth/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertStatus(429);
    }

    private function customer(): User
    {
        $user = User::factory()->create();
        $user->assignRole('customer');

        return $user;
    }

    /**
     * @return array<string, mixed>
     */
    private function login(User $user): array
    {
        return $this->postJson('/v1/auth/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertOk()->json();
    }

    private function tokenFor(User $user): string
    {
        return $this->login($user)['access_token'];
    }

    /**
     * @return array<string, mixed>
     */
    private function decodePayload(string $jwt): array
    {
        $payload = explode('.', $jwt)[1];
        $json = base64_decode(strtr($payload, '-_', '+/'));

        return json_decode($json, true, flags: JSON_THROW_ON_ERROR);
    }
}
