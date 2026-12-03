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

        $builder = $configuration->builder()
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
            ->withClaim('permissions', $user->getAllPermissions()->pluck('name')->values()->all());

        // Restaurant operators are affiliated to exactly one restaurant. The
        // claim is the gateway's source for X-Restaurant-Id (ADR-016 posture:
        // authorization facts travel in the verified token, not the client).
        if ($user->restaurant_id !== null) {
            $builder = $builder->withClaim('restaurant_id', (int) $user->restaurant_id);
        }

        $token = $builder
            ->getToken($configuration->signer(), $configuration->signingKey())
            ->toString();

        return new IssuedAccessToken($token, $expiresAt, $jti);
    }
}
