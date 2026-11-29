<?php

namespace App\Support\Jwt;

use DateTimeImmutable;

final readonly class IssuedAccessToken
{
    public function __construct(
        public string $token,
        public DateTimeImmutable $expiresAt,
        public string $jti,
    ) {}
}
