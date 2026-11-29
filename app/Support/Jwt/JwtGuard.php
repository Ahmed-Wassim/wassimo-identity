<?php

namespace App\Support\Jwt;

use Illuminate\Auth\GuardHelpers;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;

final class JwtGuard implements Guard
{
    use GuardHelpers;

    private ?Request $request = null;

    private bool $resolved = false;

    public function __construct(
        UserProvider $provider,
        private readonly JwtVerifier $verifier,
        private readonly Application $app,
    ) {
        $this->provider = $provider;
    }

    public function user(): ?Authenticatable
    {
        if (! $this->app->bound('request')) {
            return null;
        }

        $request = $this->app->make('request');

        if ($request !== $this->request) {
            $this->request = $request;
            $this->resolved = false;
            $this->user = null;
        }

        if ($this->resolved) {
            return $this->user;
        }

        $this->resolved = true;

        $token = $request->bearerToken();

        if (! is_string($token) || $token === '') {
            return null;
        }

        try {
            $claims = $this->verifier->verify($token);
        } catch (InvalidAccessToken) {
            return null;
        }

        $user = $this->provider->retrieveById($claims->userId);

        if (! $user instanceof Authenticatable) {
            return null;
        }

        $request->attributes->set('jwt_claims', $claims);
        $this->setUser($user);

        return $user;
    }

    /**
     * @param  array<string, mixed>  $credentials
     */
    public function validate(array $credentials = []): bool
    {
        return false;
    }
}
