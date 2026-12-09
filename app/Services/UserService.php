<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class UserService
{
    /**
     * @return LengthAwarePaginator<int, User>
     */
    public function search(?string $q, ?string $role, int $perPage = 20): LengthAwarePaginator
    {
        $query = User::with(['roles.permissions', 'permissions']);

        if ($q) {
            $query->where('email', 'like', '%'.$q.'%');
        }

        if ($role) {
            $query->role($role, 'api');
        }

        return $query->orderBy('id')->paginate($perPage);
    }

    public function find(int $id): User
    {
        return User::with(['roles.permissions', 'permissions'])->findOrFail($id);
    }

    /**
     * @param  array{email: string, password: string, roles?: list<string>, restaurant_id?: int|null}  $data
     */
    public function create(array $data): User
    {
        return DB::transaction(function () use ($data): User {
            $user = User::create([
                'email' => $data['email'],
                'password' => $data['password'],
                'restaurant_id' => $data['restaurant_id'] ?? null,
            ]);

            $user->syncRoles($data['roles'] ?? ['customer']);

            return $user->fresh(['roles.permissions', 'permissions']);
        });
    }

    public function delete(int $id): void
    {
        DB::transaction(function () use ($id): void {
            $user = User::findOrFail($id);
            $user->syncRoles([]);
            $user->syncPermissions([]);
            $user->authSessions()->delete();
            $user->delete();
        });
    }

    /**
     * @param  array{email?: string, password?: string, restaurant_id?: int|null}  $data
     */
    public function update(int $id, array $data): User
    {
        return DB::transaction(function () use ($id, $data): User {
            $user = User::findOrFail($id);

            $updates = array_intersect_key($data, array_flip([
                'email',
                'password',
                'restaurant_id',
            ]));

            if ($updates !== []) {
                $user->update($updates);
            }

            return $user->fresh(['roles.permissions', 'permissions']);
        });
    }

    /**
     * @param  list<string>  $roles
     */
    public function syncRoles(int $id, array $roles): User
    {
        return DB::transaction(function () use ($id, $roles): User {
            $user = User::findOrFail($id);
            $user->syncRoles($roles);

            return $user->fresh(['roles.permissions', 'permissions']);
        });
    }

    public function syncRestaurant(int $id, ?int $restaurantId): User
    {
        return DB::transaction(function () use ($id, $restaurantId): User {
            $user = User::findOrFail($id);
            $user->update(['restaurant_id' => $restaurantId]);

            return $user->fresh(['roles.permissions', 'permissions']);
        });
    }

    /**
     * @param  list<string>  $permissions
     */
    public function syncPermissions(int $id, array $permissions): User
    {
        return DB::transaction(function () use ($id, $permissions): User {
            $user = User::findOrFail($id);
            $user->syncPermissions($permissions);

            return $user->fresh(['roles.permissions', 'permissions']);
        });
    }

    /**
     * @return Collection<int, Role>
     */
    public function listRoles(): Collection
    {
        return Role::where('guard_name', 'api')->with('permissions')->orderBy('name')->get();
    }

    /**
     * @return Collection<int, Permission>
     */
    public function listPermissions(): Collection
    {
        return Permission::where('guard_name', 'api')->orderBy('name')->get();
    }
}
