<?php

namespace App\Support\Jwt;

use DateTimeImmutable;

final readonly class AccessTokenClaims
{
    /**
     * @param  list<string>  $roles
     * @param  list<string>  $permissions
     */
    public function __construct(
        public int $userId,
        public string $jti,
        public string $sessionId,
        public ?string $deviceName,
        public array $roles,
        public array $permissions,
        public ?int $restaurantId,
        public DateTimeImmutable $issuedAt,
        public DateTimeImmutable $expiresAt,
    ) {}
}
