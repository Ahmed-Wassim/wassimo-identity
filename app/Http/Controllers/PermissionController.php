<?php

namespace App\Http\Controllers;

use App\Http\Requests\RolePermission\StorePermissionRequest;
use App\Http\Requests\RolePermission\UpdatePermissionRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Spatie\Permission\Contracts\Permission as PermissionContract;
use Spatie\Permission\Models\Permission;

class PermissionController extends Controller
{
    public function index(): JsonResponse
    {
        $this->authorize('managePermissions', User::class);

        $permissions = Permission::where('guard_name', 'api')
            ->orderBy('name')
            ->get()
            ->map(fn (PermissionContract $permission) => $this->permissionData($permission));

        return response()->json(['permissions' => $permissions]);
    }

    public function store(StorePermissionRequest $request): JsonResponse
    {
        $this->authorize('managePermissions', User::class);

        $permission = Permission::create([
            'name' => $request->validated('name'),
            'guard_name' => 'api',
        ]);

        return response()->json(['permission' => $this->permissionData($permission)], 201);
    }

    public function show(int $id): JsonResponse
    {
        $this->authorize('managePermissions', User::class);

        $permission = Permission::where('guard_name', 'api')->findOrFail($id);

        return response()->json(['permission' => $this->permissionData($permission)]);
    }

    public function update(UpdatePermissionRequest $request, int $id): JsonResponse
    {
        $this->authorize('managePermissions', User::class);

        $permission = Permission::where('guard_name', 'api')->findOrFail($id);
        $permission->name = $request->validated('name');
        $permission->save();

        return response()->json(['permission' => $this->permissionData($permission)]);
    }

    public function destroy(int $id): JsonResponse
    {
        $this->authorize('managePermissions', User::class);

        Permission::where('guard_name', 'api')->findOrFail($id)->delete();

        return response()->json(null, 204);
    }

    /** @return array{id: int, name: string} */
    private function permissionData(PermissionContract $permission): array
    {
        return [
            'id' => $permission->id,
            'name' => $permission->name,
        ];
    }
}
