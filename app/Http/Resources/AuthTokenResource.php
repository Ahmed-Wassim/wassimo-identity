<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AuthTokenResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /**
         * @var array{
         *     access_token: string,
         *     refresh_token: string,
         *     token_type: string,
         *     access_token_expires_at: string,
         *     refresh_token_expires_at: string,
         *     session_id: int,
         *     user: User
         * } $payload
         */
        $payload = $this->resource;

        return [
            'access_token' => $payload['access_token'],
            'refresh_token' => $payload['refresh_token'],
            'token_type' => $payload['token_type'],
            'access_token_expires_at' => $payload['access_token_expires_at'],
            'refresh_token_expires_at' => $payload['refresh_token_expires_at'],
            'session_id' => $payload['session_id'],
            'user' => UserResource::make($payload['user']),
        ];
    }
}
