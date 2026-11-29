<?php

namespace App\Providers;

use App\Support\Jwt\JwtGuard;
use App\Support\Jwt\JwtIssuer;
use App\Support\Jwt\JwtKeyProvider;
use App\Support\Jwt\JwtVerifier;
use App\Support\Jwt\UtcClock;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;

class JwtServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(JwtKeyProvider::class, fn (): JwtKeyProvider => new JwtKeyProvider(
            (array) config('jwt.keys'),
            (string) config('jwt.active_kid'),
        ));

        $this->app->scoped(UtcClock::class, fn (): UtcClock => new UtcClock);

        $this->app->scoped(JwtIssuer::class, fn (Application $app): JwtIssuer => new JwtIssuer(
            $app->make(JwtKeyProvider::class),
            (string) config('jwt.issuer'),
            (string) config('jwt.audience'),
            (int) config('jwt.ttl_minutes'),
        ));

        $this->app->scoped(JwtVerifier::class, fn (Application $app): JwtVerifier => new JwtVerifier(
            $app->make(JwtKeyProvider::class),
            $app->make(UtcClock::class),
            (string) config('jwt.issuer'),
            (string) config('jwt.audience'),
            (int) config('jwt.leeway_seconds'),
        ));
    }

    public function boot(): void
    {
        Auth::extend('jwt', function (Application $app, string $name, array $config): JwtGuard {
            $provider = Auth::createUserProvider($config['provider'] ?? null);

            if ($provider === null) {
                throw new \RuntimeException("JWT guard [{$name}] has no valid user provider.");
            }

            return new JwtGuard(
                $provider,
                $app->make(JwtVerifier::class),
                $app,
            );
        });
    }
}
