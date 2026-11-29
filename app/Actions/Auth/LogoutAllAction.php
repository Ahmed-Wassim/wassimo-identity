<?php

namespace App\Actions\Auth;

use App\Models\User;
use App\Services\AuthService;

class LogoutAllAction
{
    public function __construct(private AuthService $auth) {}

    public function handle(User $user): void
    {
        $this->auth->logoutAll($user);
    }
}
