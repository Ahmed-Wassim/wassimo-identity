<?php

namespace App\Actions\User;

use App\Models\User;
use App\Services\UserService;
use App\Support\ApiProblem;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;

class CreateUserAction
{
    public function __construct(private UserService $users) {}

    /** @param array{email: string, password: string, roles?: list<string>, restaurant_id?: int|null} $data */
    public function handle(array $data): User|JsonResponse
    {
        if (User::where('email', $data['email'])->exists()) {
            return ApiProblem::make(409, 'email already registered');
        }

        try {
            return $this->users->create($data);
        } catch (QueryException $e) {
            if ((string) $e->getCode() === '23000') {
                return ApiProblem::make(409, 'email already registered');
            }

            throw $e;
        }
    }
}
