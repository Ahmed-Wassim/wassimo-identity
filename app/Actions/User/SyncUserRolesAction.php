<?php

namespace App\Actions\User;

use App\Models\User;
use App\Services\UserService;

class SyncUserRolesAction
{
    public function __construct(private UserService $users) {}

    /** @param list<string> $roles */
    public function handle(int $id, array $roles): User
    {
        return $this->users->syncRoles($id, $roles);
    }
}
