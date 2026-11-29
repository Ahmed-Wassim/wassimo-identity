<?php

namespace App\Actions\Auth;

use App\Models\User;
use App\Services\AuthService;
use App\Support\ApiProblem;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;

class RegisterUserAction
{
    public function __construct(private AuthService $auth) {}

    /** @param array{email: string, password: string} $data */
    public function handle(array $data): User|JsonResponse
    {
        if (User::where('email', $data['email'])->exists()) {
            return ApiProblem::make(409, 'email already registered');
        }

        try {
            return $this->auth->register($data);
        } catch (QueryException $e) {
            if ((string) $e->getCode() === '23000') {
                return ApiProblem::make(409, 'email already registered');
            }

            throw $e;
        }
    }
}
