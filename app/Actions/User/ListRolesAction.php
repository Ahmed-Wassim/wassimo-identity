<?php

namespace App\Actions\User;

use App\Services\UserService;
use Illuminate\Support\Collection;
use Spatie\Permission\Models\Role;

class ListRolesAction
{
    public function __construct(private UserService $users) {}

    /** @return Collection<int, Role> */
    public function handle(): Collection
    {
        return $this->users->listRoles();
    }
}
