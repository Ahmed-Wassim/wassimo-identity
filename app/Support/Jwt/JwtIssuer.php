<?php

namespace App\Support\Jwt;

use App\Models\User;
use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Support\Str;
use Lcobucci\JWT\Configuration;
use Lcobucci\JWT\Signer\Eddsa;

final class JwtIssuer
{
    public function __construct(
        private readonly JwtKeyProvider $keys,
        private readonly string $issuer,
        private readonly string $audience,
        private readonly int $ttlMinutes,
    ) {}

    public function issue(User $user, string $sessionId, ?string $deviceName): IssuedAccessToken
    {
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $expiresAt = $now->add(new DateInterval('PT'.$this->ttlMinutes.'M'));
        $jti = (string) Str::uuid();

        $configuration = Configuration::forAsymmetricSigner(
            new Eddsa,
            $this->keys->signingKey(),
            $this->keys->verificationKeyForActiveKid(),
        );

        $token = $configuration->builder()
            ->withHeader('kid', $this->keys->activeKid())
            ->issuedBy($this->issuer)
            ->permittedFor($this->audience)
            ->relatedTo((string) $user->id)
            ->identifiedBy($jti)
            ->issuedAt($now)
            ->canOnlyBeUsedAfter($now)
            ->expiresAt($expiresAt)
            ->withClaim('sid', $sessionId)
            ->withClaim('device', $deviceName)
            ->withClaim('roles', $user->getRoleNames()->values()->all())
            ->withClaim('permissions', $user->getAllPermissions()->pluck('name')->values()->all())
            ->getToken($configuration->signer(), $configuration->signingKey())
            ->toString();

        return new IssuedAccessToken($token, $expiresAt, $jti);
    }
}
