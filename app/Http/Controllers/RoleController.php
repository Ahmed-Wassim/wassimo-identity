<?php

namespace App\Http\Controllers;

use App\Http\Requests\RolePermission\StoreRoleRequest;
use App\Http\Requests\RolePermission\UpdateRoleRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function index(): JsonResponse
    {
        $this->authorize('manageRoles', User::class);

        $roles = Role::where('guard_name', 'api')
            ->with('permissions')
            ->orderBy('name')
            ->get()
            ->map(fn (Role $role) => $this->roleData($role));

        return response()->json(['roles' => $roles]);
    }

    public function store(StoreRoleRequest $request): JsonResponse
    {
        $this->authorize('manageRoles', User::class);

        $data = $request->validated();
        $role = Role::create([
            'name' => $data['name'],
            'guard_name' => 'api',
        ]);
        $role->syncPermissions($data['permissions'] ?? []);

        return response()->json(['role' => $this->roleData($role->fresh('permissions'))], 201);
    }

    public function show(int $id): JsonResponse
    {
        $this->authorize('manageRoles', User::class);

        $role = Role::where('guard_name', 'api')->with('permissions')->findOrFail($id);

        return response()->json(['role' => $this->roleData($role)]);
    }

    public function update(UpdateRoleRequest $request, int $id): JsonResponse
    {
        $this->authorize('manageRoles', User::class);

        $role = Role::where('guard_name', 'api')->findOrFail($id);
        $data = $request->validated();

        if (isset($data['name'])) {
            $role->name = $data['name'];
            $role->save();
        }

        if (array_key_exists('permissions', $data)) {
            $role->syncPermissions($data['permissions']);
        }

        return response()->json(['role' => $this->roleData($role->fresh('permissions'))]);
    }

    public function destroy(int $id): JsonResponse
    {
        $this->authorize('manageRoles', User::class);

        $role = Role::where('guard_name', 'api')->findOrFail($id);
        if ($role->name === 'admin') {
            abort(422, 'The admin role cannot be deleted.');
        }

        $role->delete();

        return response()->json(null, 204);
    }

    /** @return array{id: int, name: string, permissions: list<string>} */
    private function roleData(Role $role): array
    {
        return [
            'id' => $role->id,
            'name' => $role->name,
            'permissions' => $role->permissions->pluck('name')->values()->all(),
        ];
    }
}
