<?php

namespace App\Services;

use App\Http\Resources\UserResource;
use App\Models\AuthSession;
use App\Models\RefreshToken;
use App\Models\User;
use App\Support\Jwt\IssuedAccessToken;
use App\Support\Jwt\JwtIssuer;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthService
{
    private static ?string $dummyHash = null;

    public function __construct(private JwtIssuer $jwt) {}

    private static function dummyHash(): string
    {
        return self::$dummyHash ??= Hash::make(Str::random(32));
    }

    /**
     * @param  array{email: string, password: string}  $data
     */
    public function register(array $data): User
    {
        return DB::transaction(function () use ($data): User {
            $user = User::create($data);
            $user->assignRole('customer');

            return $user->fresh(['roles.permissions', 'permissions']);
        });
    }

    public function attemptLogin(string $email, string $password): ?User
    {
        $user = User::where('email', $email)->first();

        $passwordOk = $user
            ? Hash::check($password, $user->password)
            : Hash::check($password, self::dummyHash());

        if (! $user || ! $passwordOk) {
            return null;
        }

        return $user;
    }

    /**
     * @return array<string, mixed>
     */
    public function issueTokenPair(
        User $user,
        ?string $deviceName = null,
        ?string $ipAddress = null,
        ?string $userAgent = null,
    ): array {
        return DB::transaction(function () use ($user, $deviceName, $ipAddress, $userAgent): array {
            $session = $user->authSessions()->create([
                'device_name' => $this->normalizeDeviceName($deviceName),
                'ip_address' => $ipAddress,
                'user_agent' => $this->truncate($userAgent, 255),
                'last_used_at' => now(),
            ]);

            $refresh = $this->createRefreshToken($session);
            $access = $this->jwt->issue($user, (string) $session->id, $session->device_name);

            return $this->tokenPayload($access, $refresh, $session);
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function refresh(string $presentedToken, ?string $ipAddress = null, ?string $userAgent = null): array
    {
        if ($presentedToken === '') {
            abort(401, 'invalid refresh token');
        }

        $payload = DB::transaction(function () use ($presentedToken, $ipAddress, $userAgent): ?array {
            $token = RefreshToken::query()
                ->where('token_hash', hash('sha256', $presentedToken))
                ->lockForUpdate()
                ->first();

            if ($token === null) {
                return null;
            }

            $session = $token->authSession()->lockForUpdate()->first();

            if ($session === null || $session->isRevoked()) {
                return null;
            }

            if ($token->isExpired() || $session->refresh_expires_at?->isPast() || $token->isUsed()) {
                $session->revoke();

                return null;
            }

            $user = $session->user;

            if ($user === null) {
                $session->revoke();

                return null;
            }

            $token->forceFill(['used_at' => now()])->save();

            $refresh = $this->createRefreshToken($session);
            $token->forceFill(['replaced_by_id' => $refresh['model']->id])->save();

            $session->forceFill([
                'last_used_at' => now(),
                'ip_address' => $ipAddress,
                'user_agent' => $this->truncate($userAgent, 255),
            ])->save();

            $access = $this->jwt->issue($user, (string) $session->id, $session->device_name);

            return $this->tokenPayload($access, $refresh, $session) + [
                'user' => UserResource::make($user),
            ];
        });

        if ($payload === null) {
            abort(401, 'invalid refresh token');
        }

        return $payload;
    }

    public function logout(User $user, ?string $sessionId): void
    {
        if ($sessionId === null || ! ctype_digit($sessionId)) {
            return;
        }

        $user->authSessions()
            ->whereNull('revoked_at')
            ->whereKey((int) $sessionId)
            ->update(['revoked_at' => now()]);
    }

    public function logoutAll(User $user): void
    {
        $user->authSessions()
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);
    }

    public function changePassword(User $user, ?string $sessionId, string $currentPassword, string $newPassword): bool
    {
        if (! Hash::check($currentPassword, $user->password)) {
            return false;
        }

        DB::transaction(function () use ($user, $sessionId, $newPassword): void {
            $user->update(['password' => $newPassword]);

            $query = $user->authSessions()->whereNull('revoked_at');

            if ($sessionId !== null && ctype_digit($sessionId)) {
                $query->whereKeyNot((int) $sessionId);
            }

            $query->update(['revoked_at' => now()]);
        });

        return true;
    }

    /** @return Collection<int, AuthSession> */
    public function tokenSessions(User $user): Collection
    {
        return $user->authSessions()
            ->whereNull('revoked_at')
            ->orderByDesc('created_at')
            ->get();
    }

    public function revokeToken(User $user, int $id): bool
    {
        $session = $user->authSessions()
            ->whereNull('revoked_at')
            ->find($id);

        if ($session === null) {
            return false;
        }

        $session->revoke();

        return true;
    }

    /**
     * @return array{plain: string, model: RefreshToken, expires_at: Carbon}
     */
    private function createRefreshToken(AuthSession $session): array
    {
        $plain = Str::random(64);
        $expiresAt = now()->addMinutes((int) config('jwt.refresh_ttl_minutes', 43200));

        $token = $session->refreshTokens()->create([
            'token_hash' => hash('sha256', $plain),
            'expires_at' => $expiresAt,
        ]);

        $session->forceFill(['refresh_expires_at' => $expiresAt])->save();

        return [
            'plain' => $plain,
            'model' => $token,
            'expires_at' => $expiresAt,
        ];
    }

    /**
     * @param  array{plain: string, model: RefreshToken, expires_at: Carbon}  $refresh
     * @return array<string, mixed>
     */
    private function tokenPayload(IssuedAccessToken $access, array $refresh, AuthSession $session): array
    {
        return [
            'access_token' => $access->token,
            'refresh_token' => $refresh['plain'],
            'token_type' => 'Bearer',
            'access_token_expires_at' => $access->expiresAt->format(DATE_ATOM),
            'refresh_token_expires_at' => $refresh['expires_at']->toIso8601String(),
            'session_id' => $session->id,
        ];
    }

    private function normalizeDeviceName(?string $deviceName): string
    {
        $deviceName = trim((string) $deviceName);

        return $deviceName === '' ? 'api' : mb_substr($deviceName, 0, 64);
    }

    private function truncate(?string $value, int $length): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return mb_substr($value, 0, $length);
    }
}
