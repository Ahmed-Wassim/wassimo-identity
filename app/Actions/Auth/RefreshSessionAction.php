<?php

namespace App\Actions\Auth;

use App\Services\AuthService;

class RefreshSessionAction
{
    public function __construct(private AuthService $auth) {}

    /** @return array<string, mixed> */
    public function handle(string $refreshToken, ?string $ip, ?string $userAgent): array
    {
        return $this->auth->refresh($refreshToken, $ip, $userAgent);
    }
}
