<?php

namespace App\Http\Controllers;

use App\Actions\User\CreateUserAction;
use App\Actions\User\DeleteUserAction;
use App\Actions\User\ListPermissionsAction;
use App\Actions\User\ListRolesAction;
use App\Actions\User\ListUsersAction;
use App\Actions\User\ShowUserAction;
use App\Actions\User\SyncUserPermissionsAction;
use App\Actions\User\SyncUserRestaurantAction;
use App\Actions\User\SyncUserRolesAction;
use App\Http\Requests\User\ListUsersRequest;
use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\SyncPermissionsRequest;
use App\Http\Requests\User\SyncRestaurantRequest;
use App\Http\Requests\User\SyncRolesRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class UserController extends Controller
{
    public function index(ListUsersRequest $request, ListUsersAction $action): JsonResponse
    {
        $this->authorize('viewAny', User::class);

        $data = $request->validated();
        $paginated = $action->handle($data['q'] ?? null, $data['role'] ?? null, (int) ($data['per_page'] ?? 20));

        return response()->json([
            'users' => UserResource::collection(collect($paginated->items())),
            'meta' => [
                'current_page' => $paginated->currentPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
                'last_page' => $paginated->lastPage(),
            ],
        ]);
    }

    public function show(int $id, ShowUserAction $action): JsonResponse
    {
        $user = $action->handle($id);
        $this->authorize('view', $user);

        return response()->json(['user' => UserResource::make($user)]);
    }

    public function store(StoreUserRequest $request, CreateUserAction $action): JsonResponse
    {
        $this->authorize('create', User::class);

        $data = $request->validated();

        if (in_array('admin', $data['roles'] ?? [], true)) {
            $this->authorize('assignAdminRole', User::class);
        }

        $result = $action->handle($data);

        if ($result instanceof JsonResponse) {
            return $result;
        }

        return response()->json(['user' => UserResource::make($result)], 201);
    }

    public function destroy(int $id, ShowUserAction $show, DeleteUserAction $action): JsonResponse
    {
        $user = $show->handle($id);
        $this->authorize('delete', $user);
        $action->handle($id);

        return response()->json(null, 204);
    }

    public function syncRoles(SyncRolesRequest $request, int $id, ShowUserAction $show, SyncUserRolesAction $action): JsonResponse
    {
        $user = $show->handle($id);
        $this->authorize('assignRoles', $user);

        $roles = $request->validated('roles');

        if (in_array('admin', $roles, true) || $user->hasRole('admin')) {
            $this->authorize('assignAdminRole', User::class);
        }

        return response()->json(['user' => UserResource::make($action->handle($id, $roles))]);
    }

    public function syncRestaurant(SyncRestaurantRequest $request, int $id, ShowUserAction $show, SyncUserRestaurantAction $action): JsonResponse
    {
        $user = $show->handle($id);
        $this->authorize('assignRestaurant', $user);

        return response()->json(['user' => UserResource::make(
            $action->handle($id, $request->validated('restaurant_id')),
        )]);
    }

    public function syncPermissions(SyncPermissionsRequest $request, int $id, ShowUserAction $show, SyncUserPermissionsAction $action): JsonResponse
    {
        $user = $show->handle($id);
        $this->authorize('assignPermissions', $user);

        return response()->json(['user' => UserResource::make(
            $action->handle($id, $request->validated('permissions')),
        )]);
    }

    public function roles(ListRolesAction $action): JsonResponse
    {
        $this->authorize('viewAny', User::class);

        $roles = $action->handle()->map(fn ($r) => [
            'id' => $r->id,
            'name' => $r->name,
            'permissions' => $r->permissions->pluck('name')->values()->all(),
        ]);

        return response()->json(['roles' => $roles]);
    }

    public function permissions(ListPermissionsAction $action): JsonResponse
    {
        $this->authorize('viewAny', User::class);

        $permissions = $action->handle()->map(fn ($p) => [
            'id' => $p->id,
            'name' => $p->name,
        ]);

        return response()->json(['permissions' => $permissions]);
    }
}
