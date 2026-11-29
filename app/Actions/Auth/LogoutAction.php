<?php

namespace App\Actions\Auth;

use App\Models\User;
use App\Services\AuthService;

class LogoutAction
{
    public function __construct(private AuthService $auth) {}

    public function handle(User $user, ?string $sessionId): void
    {
        $this->auth->logout($user, $sessionId);
    }
}
