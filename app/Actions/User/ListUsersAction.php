<?php

namespace App\Actions\User;

use App\Models\User;
use App\Services\UserService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListUsersAction
{
    public function __construct(private UserService $users) {}

    /** @return LengthAwarePaginator<int, User> */
    public function handle(?string $q, ?string $role, int $perPage): LengthAwarePaginator
    {
        return $this->users->search($q, $role, $perPage);
    }
}
