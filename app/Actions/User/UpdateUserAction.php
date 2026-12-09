<?php

namespace App\Actions\User;

use App\Models\User;
use App\Services\UserService;

class UpdateUserAction
{
    public function __construct(private UserService $users) {}

    /**
     * @param  array{email?: string, password?: string, restaurant_id?: int|null}  $data
     */
    public function handle(int $id, array $data): User
    {
        return $this->users->update($id, $data);
    }
}
