<?php

namespace App\Actions\User;

use App\Services\UserService;
use Illuminate\Support\Collection;
use Spatie\Permission\Models\Permission;

class ListPermissionsAction
{
    public function __construct(private UserService $users) {}

    /** @return Collection<int, Permission> */
    public function handle(): Collection
    {
        return $this->users->listPermissions();
    }
}
