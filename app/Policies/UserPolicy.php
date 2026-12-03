<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->hasPermissionTo('users.list');
    }

    public function view(User $actor, User $target): bool
    {
        return $actor->hasPermissionTo('users.read');
    }

    public function create(User $actor): bool
    {
        return $actor->hasPermissionTo('users.create');
    }

    public function delete(User $actor, User $target): bool
    {
        if ($actor->is($target)) {
            return false;
        }

        if (! $actor->hasPermissionTo('users.delete')) {
            return false;
        }

        return ! $target->hasRole('admin') || $actor->hasRole('admin');
    }

    public function assignRoles(User $actor, User $target): bool
    {
        if (! $actor->hasPermissionTo('users.assign_roles')) {
            return false;
        }

        return ! $target->hasRole('admin') || $actor->hasRole('admin');
    }

    public function assignRestaurant(User $actor, User $target): bool
    {
        if (! $actor->hasPermissionTo('users.assign_restaurant')) {
            return false;
        }

        return ! $target->hasRole('admin') || $actor->hasRole('admin');
    }

    public function assignPermissions(User $actor, User $target): bool
    {
        if (! $actor->hasPermissionTo('users.assign_permissions')) {
            return false;
        }

        return ! $target->hasRole('admin') || $actor->hasRole('admin');
    }

    public function assignAdminRole(User $actor): bool
    {
        return $actor->hasRole('admin') && $actor->hasPermissionTo('users.assign_admin');
    }
}
