<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_admin_can_update_a_user(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $target = User::factory()->create();

        $this->putJson('/v1/users/'.$target->id, [
            'email' => 'updated@example.com',
            'restaurant_id' => 9,
        ], $this->authHeader($admin))
            ->assertOk()
            ->assertJsonPath('user.email', 'updated@example.com')
            ->assertJsonPath('user.restaurant_id', 9);

        $this->assertDatabaseHas('users', [
            'id' => $target->id,
            'email' => 'updated@example.com',
            'restaurant_id' => 9,
        ]);
    }

    public function test_customer_cannot_update_a_user(): void
    {
        $customer = User::factory()->create();
        $customer->assignRole('customer');
        $target = User::factory()->create();

        $this->putJson('/v1/users/'.$target->id, [
            'email' => 'blocked@example.com',
        ], $this->authHeader($customer))->assertForbidden();
    }

    private function authHeader(User $user): array
    {
        $token = $this->postJson('/v1/auth/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertOk()->json('access_token');

        return ['Authorization' => 'Bearer '.$token];
    }
}
