<?php

namespace App\Actions\User;

use App\Services\UserService;

class DeleteUserAction
{
    public function __construct(private UserService $users) {}

    public function handle(int $id): void
    {
        $this->users->delete($id);
    }
}
