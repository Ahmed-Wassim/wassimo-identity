<?php

namespace App\Actions\Auth;

use App\Models\User;
use App\Services\AuthService;
use App\Support\ApiProblem;
use Illuminate\Http\JsonResponse;

class RevokeAuthSessionAction
{
    public function __construct(private AuthService $auth) {}

    public function handle(User $user, int $id): ?JsonResponse
    {
        if (! $this->auth->revokeToken($user, $id)) {
            return ApiProblem::make(403, 'forbidden');
        }

        return null;
    }
}
