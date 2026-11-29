<?php

namespace App\Providers;

use App\Models\User;
use App\Policies\UserPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Schema::defaultStringLength(191);
        JsonResource::withoutWrapping();

        Gate::policy(User::class, UserPolicy::class);

        $this->configureRateLimiting();
    }

    private function configureRateLimiting(): void
    {
        RateLimiter::for('auth.login', function (Request $request): array {
            $email = Str::lower(trim((string) $request->input('email')));

            return [
                Limit::perMinute(5)->by('auth.login:email:'.($email !== '' ? $email : 'unknown')),
                Limit::perMinute(20)->by('auth.login:ip:'.$request->ip()),
            ];
        });

        RateLimiter::for('auth.register', function (Request $request): Limit {
            return Limit::perMinute(5)->by('auth.register:ip:'.$request->ip());
        });

        RateLimiter::for('auth.refresh', function (Request $request): Limit {
            return Limit::perMinute(30)->by('auth.refresh:ip:'.$request->ip());
        });
    }
}
