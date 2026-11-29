<?php

namespace App\Actions\User;

use App\Models\User;
use App\Services\UserService;

class ShowUserAction
{
    public function __construct(private UserService $users) {}

    public function handle(int $id): User
    {
        return $this->users->find($id);
    }
}
