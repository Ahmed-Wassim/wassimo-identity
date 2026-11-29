<?php

namespace App\Actions\User;

use App\Models\User;
use App\Services\UserService;

class SyncUserPermissionsAction
{
    public function __construct(private UserService $users) {}

    /** @param list<string> $permissions */
    public function handle(int $id, array $permissions): User
    {
        return $this->users->syncPermissions($id, $permissions);
    }
}
