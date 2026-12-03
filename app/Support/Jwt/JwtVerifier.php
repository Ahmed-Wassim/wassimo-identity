<?php

namespace App\Support\Jwt;

use DateInterval;
use Lcobucci\JWT\Encoding\JoseEncoder;
use Lcobucci\JWT\Signer\Eddsa;
use Lcobucci\JWT\Token\Parser;
use Lcobucci\JWT\UnencryptedToken;
use Lcobucci\JWT\Validation\Constraint\IssuedBy;
use Lcobucci\JWT\Validation\Constraint\LooseValidAt;
use Lcobucci\JWT\Validation\Constraint\PermittedFor;
use Lcobucci\JWT\Validation\Constraint\SignedWith;
use Lcobucci\JWT\Validation\Validator;
use Psr\Clock\ClockInterface;
use Throwable;

final class JwtVerifier
{
    private const CLOCK_SKEW_SECONDS = 30;

    public function __construct(
        private readonly JwtKeyProvider $keys,
        private readonly ClockInterface $clock,
        private readonly string $issuer,
        private readonly string $audience,
    ) {}

    public function verify(string $jwt): AccessTokenClaims
    {
        try {
            $token = (new Parser(new JoseEncoder))->parse($jwt);
        } catch (Throwable) {
            throw new InvalidAccessToken;
        }

        if (! $token instanceof UnencryptedToken) {
            throw new InvalidAccessToken;
        }

        $kid = $token->headers()->get('kid');

        if (! is_string($kid) || ! $this->keys->knows($kid)) {
            throw new InvalidAccessToken;
        }

        $constraints = [
            new SignedWith(new Eddsa, $this->keys->verificationKey($kid)),
            new IssuedBy($this->issuer),
            new PermittedFor($this->audience),
            new LooseValidAt($this->clock, new DateInterval('PT'.self::CLOCK_SKEW_SECONDS.'S')),
            new RequireClaims(['sub', 'jti', 'iat', 'nbf', 'exp', 'sid']),
        ];

        try {
            (new Validator)->assert($token, ...$constraints);
        } catch (Throwable) {
            throw new InvalidAccessToken;
        }

        return $this->claimsFrom($token);
    }

    private function claimsFrom(UnencryptedToken $token): AccessTokenClaims
    {
        $claims = $token->claims();
        $subject = $claims->get('sub');
        $jti = $claims->get('jti');
        $sid = $claims->get('sid');
        $issuedAt = $claims->get('iat');
        $notBefore = $claims->get('nbf');
        $expiresAt = $claims->get('exp');
        $device = $claims->get('device');
        $restaurantId = $claims->get('restaurant_id');

        if (! is_string($subject) || ! ctype_digit($subject) || (int) $subject < 1) {
            throw new InvalidAccessToken;
        }

        if (! is_string($jti) || $jti === '') {
            throw new InvalidAccessToken;
        }

        if (! is_string($sid) || $sid === '') {
            throw new InvalidAccessToken;
        }

        if (! $issuedAt instanceof \DateTimeImmutable || ! $notBefore instanceof \DateTimeImmutable || ! $expiresAt instanceof \DateTimeImmutable) {
            throw new InvalidAccessToken;
        }

        if ($restaurantId !== null && (! is_int($restaurantId) || $restaurantId < 1)) {
            throw new InvalidAccessToken;
        }

        return new AccessTokenClaims(
            userId: (int) $subject,
            jti: $jti,
            sessionId: $sid,
            deviceName: is_string($device) && $device !== '' ? $device : null,
            roles: $this->stringList($claims->get('roles')),
            permissions: $this->stringList($claims->get('permissions')),
            restaurantId: $restaurantId,
            issuedAt: $issuedAt,
            expiresAt: $expiresAt,
        );
    }

    /**
     * @return list<string>
     */
    private function stringList(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        return array_values(array_filter(
            $value,
            static fn (mixed $item): bool => is_string($item) && $item !== '',
        ));
    }
}
