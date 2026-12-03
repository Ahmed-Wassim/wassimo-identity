<?php

namespace App\Actions\User;

use App\Models\User;
use App\Services\UserService;

class SyncUserRestaurantAction
{
    public function __construct(private UserService $users) {}

    public function handle(int $id, ?int $restaurantId): User
    {
        return $this->users->syncRestaurant($id, $restaurantId);
    }
}
