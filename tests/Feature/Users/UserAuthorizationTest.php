<?php

namespace Tests\Feature\Users;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_customers_cannot_list_users(): void
    {
        $customer = $this->userWithRole('customer');

        $this->getJson('/v1/users', $this->authHeader($customer))
            ->assertForbidden();
    }

    public function test_customers_cannot_assign_themselves_admin(): void
    {
        $customer = $this->userWithRole('customer');
        $victim = $this->userWithRole('customer');

        $this->putJson('/v1/users/'.$victim->id.'/roles', [
            'roles' => ['admin'],
        ], $this->authHeader($customer))->assertForbidden();

        $this->assertFalse($customer->fresh()->hasRole('admin'));
    }

    public function test_admins_can_list_and_create_users(): void
    {
        $admin = $this->userWithRole('admin');

        $this->getJson('/v1/users', $this->authHeader($admin))->assertOk();

        $response = $this->postJson('/v1/users', [
            'email' => 'created@example.com',
            'password' => 'password123',
            'roles' => ['restaurant'],
            'restaurant_id' => 7,
        ], $this->authHeader($admin));

        $response->assertCreated()
            ->assertJsonPath('user.roles.0', 'restaurant')
            ->assertJsonPath('user.restaurant_id', 7);
    }

    public function test_only_an_admin_can_assign_a_restaurant_affiliation(): void
    {
        $customer = $this->userWithRole('customer');
        $target = $this->userWithRole('restaurant');
        $admin = $this->userWithRole('admin');

        $this->putJson('/v1/users/'.$target->id.'/restaurant', [
            'restaurant_id' => 3,
        ], $this->authHeader($customer))->assertForbidden();

        $this->putJson('/v1/users/'.$target->id.'/restaurant', [
            'restaurant_id' => 3,
        ], $this->authHeader($admin))->assertOk()
            ->assertJsonPath('user.restaurant_id', 3);
    }

    public function test_the_access_token_carries_the_restaurant_claim(): void
    {
        $admin = $this->userWithRole('admin');

        $response = $this->postJson('/v1/users', [
            'email' => 'operator@example.com',
            'password' => 'password123',
            'roles' => ['restaurant'],
            'restaurant_id' => 12,
        ], $this->authHeader($admin))->assertCreated();

        $token = $this->postJson('/v1/auth/login', [
            'email' => 'operator@example.com',
            'password' => 'password123',
        ])->assertOk()->json('access_token');

        $payload = json_decode(base64_decode(strtr(explode('.', $token)[1], '-_', '+/')), true);

        $this->assertSame(12, $payload['restaurant_id']);
        $this->assertSame($response->json('user.id'), (int) $payload['sub']);
    }

    public function test_an_admin_cannot_delete_their_own_account(): void
    {
        $admin = $this->userWithRole('admin');

        $this->deleteJson('/v1/users/'.$admin->id, [], $this->authHeader($admin))
            ->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_deleting_a_user_removes_role_and_permission_pivots(): void
    {
        $admin = $this->userWithRole('admin');
        $victim = $this->userWithRole('customer');
        $victim->givePermissionTo('orders.read_all');

        $this->deleteJson('/v1/users/'.$victim->id, [], $this->authHeader($admin))
            ->assertNoContent();

        $this->assertDatabaseMissing('users', ['id' => $victim->id]);
        $this->assertSame(0, DB::table('model_has_roles')
            ->where('model_id', $victim->id)
            ->where('model_type', User::class)
            ->count());
        $this->assertSame(0, DB::table('model_has_permissions')
            ->where('model_id', $victim->id)
            ->where('model_type', User::class)
            ->count());
    }

    public function test_only_an_admin_can_grant_the_admin_role(): void
    {
        $manager = $this->userWithRole('manager');
        $target = $this->userWithRole('customer');
        $admin = $this->userWithRole('admin');

        $this->putJson('/v1/users/'.$target->id.'/roles', [
            'roles' => ['admin'],
        ], $this->authHeader($manager))->assertForbidden();

        $this->putJson('/v1/users/'.$target->id.'/roles', [
            'roles' => ['admin'],
        ], $this->authHeader($admin))->assertOk();

        $this->assertTrue($target->fresh()->hasRole('admin'));
    }

    public function test_a_non_admin_cannot_modify_an_admin_account(): void
    {
        $manager = $this->userWithRole('manager');
        $admin = $this->userWithRole('admin');

        $this->putJson('/v1/users/'.$admin->id.'/roles', [
            'roles' => ['customer'],
        ], $this->authHeader($manager))->assertForbidden();

        $this->assertTrue($admin->fresh()->hasRole('admin'));
    }

    private function userWithRole(string $role): User
    {
        if ($role === 'manager') {
            $managerRole = Role::firstOrCreate([
                'name' => 'manager',
                'guard_name' => 'api',
            ]);
            $managerRole->syncPermissions(['users.list', 'users.read', 'users.assign_roles']);
        }

        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    /**
     * @return array<string, string>
     */
    private function authHeader(User $user): array
    {
        $token = $this->postJson('/v1/auth/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertOk()->json('access_token');

        return ['Authorization' => 'Bearer '.$token];
    }
}
