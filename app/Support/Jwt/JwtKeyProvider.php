<?php

namespace App\Support\Jwt;

use Lcobucci\JWT\Signer\Key;
use Lcobucci\JWT\Signer\Key\InMemory;

final class JwtKeyProvider
{
    private const SECRET_KEY_BYTES = 64;

    private const PUBLIC_KEY_BYTES = 32;

    /**
     * @param  array<string, array{private?: string, public?: string}>  $keys
     */
    public function __construct(
        private readonly array $keys,
        private readonly string $activeKid,
    ) {}

    public function activeKid(): string
    {
        return $this->activeKid;
    }

    public function knows(string $kid): bool
    {
        return isset($this->keys[$kid]);
    }

    public function signingKey(): Key
    {
        return InMemory::plainText(
            $this->decode($this->activeKid, 'private', self::SECRET_KEY_BYTES),
        );
    }

    public function verificationKey(string $kid): Key
    {
        return InMemory::plainText(
            $this->decode($kid, 'public', self::PUBLIC_KEY_BYTES),
        );
    }

    private function decode(string $kid, string $type, int $expectedBytes): string
    {
        $path = $this->keys[$kid][$type] ?? null;

        if (! is_string($path) || $path === '') {
            throw new JwtConfigurationException("JWT {$type} key for kid [{$kid}] is not configured.");
        }

        if (! is_file($path) || ! is_readable($path)) {
            throw new JwtConfigurationException("JWT {$type} key for kid [{$kid}] not found at {$path}.");
        }

        $encoded = trim((string) file_get_contents($path));

        if ($encoded === '') {
            throw new JwtConfigurationException("JWT {$type} key for kid [{$kid}] at {$path} is empty.");
        }

        $decoded = base64_decode(strtr($encoded, '-_', '+/'), true);

        if ($decoded === false || strlen($decoded) !== $expectedBytes) {
            $actual = $decoded === false ? 'not base64url' : strlen($decoded).' bytes';

            throw new JwtConfigurationException(
                "JWT {$type} key for kid [{$kid}] is invalid: expected {$expectedBytes} bytes, got {$actual}.",
            );
        }

        return $decoded;
    }
}
