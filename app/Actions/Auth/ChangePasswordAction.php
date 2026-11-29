<?php

namespace App\Actions\Auth;

use App\Models\User;
use App\Services\AuthService;
use App\Support\ApiProblem;
use Illuminate\Http\JsonResponse;

class ChangePasswordAction
{
    public function __construct(private AuthService $auth) {}

    public function handle(User $user, ?string $sessionId, string $currentPassword, string $newPassword): ?JsonResponse
    {
        $ok = $this->auth->changePassword($user, $sessionId, $currentPassword, $newPassword);

        if (! $ok) {
            return ApiProblem::make(422, 'current password is incorrect');
        }

        return null;
    }
}
