<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RolePermissionCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_admin_can_create_update_and_delete_a_role(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $created = $this->postJson('/v1/roles', [
            'name' => 'publisher',
            'permissions' => ['catalog.read'],
        ], $this->authHeader($admin))
            ->assertCreated()
            ->assertJsonPath('role.name', 'publisher');

        $roleId = $created->json('role.id');

        $this->putJson('/v1/roles/'.$roleId, [
            'name' => 'editor',
            'permissions' => ['menu.write'],
        ], $this->authHeader($admin))
            ->assertOk()
            ->assertJsonPath('role.name', 'editor')
            ->assertJsonPath('role.permissions.0', 'menu.write');

        $this->deleteJson('/v1/roles/'.$roleId, [], $this->authHeader($admin))
            ->assertNoContent();
    }

    public function test_customer_cannot_manage_permissions(): void
    {
        $customer = User::factory()->create();
        $customer->assignRole('customer');

        $this->postJson('/v1/permissions', [
            'name' => 'report.read',
        ], $this->authHeader($customer))->assertForbidden();
    }

    public function test_admin_can_manage_permissions(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $created = $this->postJson('/v1/permissions', [
            'name' => 'report.read',
        ], $this->authHeader($admin))->assertCreated();

        $permissionId = $created->json('permission.id');

        $this->putJson('/v1/permissions/'.$permissionId, [
            'name' => 'report.export',
        ], $this->authHeader($admin))
            ->assertOk()
            ->assertJsonPath('permission.name', 'report.export');

        $this->deleteJson('/v1/permissions/'.$permissionId, [], $this->authHeader($admin))
            ->assertNoContent();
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
