<?php

namespace App\Actions\Auth;

use App\Services\AuthService;
use App\Support\ApiProblem;
use Illuminate\Http\JsonResponse;

class LoginUserAction
{
    public function __construct(private AuthService $auth) {}

    /** @return array<string, mixed>|JsonResponse */
    public function handle(string $email, string $password, ?string $deviceName, ?string $ip, ?string $userAgent): array|JsonResponse
    {
        $user = $this->auth->attemptLogin($email, $password);

        if (! $user) {
            return ApiProblem::make(401, 'invalid credentials');
        }

        return $this->auth->issueTokenPair($user, $deviceName, $ip, $userAgent) + [
            'user' => $user,
        ];
    }
}
