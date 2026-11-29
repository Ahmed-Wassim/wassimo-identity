<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $auth_session_id
 * @property string $token_hash
 * @property Carbon $expires_at
 * @property Carbon|null $used_at
 * @property int|null $replaced_by_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read AuthSession $authSession
 * @property-read RefreshToken|null $replacedBy
 */
class RefreshToken extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'token_hash',
        'expires_at',
        'used_at',
        'replaced_by_id',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<AuthSession, $this> */
    public function authSession(): BelongsTo
    {
        return $this->belongsTo(AuthSession::class);
    }

    /** @return BelongsTo<RefreshToken, $this> */
    public function replacedBy(): BelongsTo
    {
        return $this->belongsTo(self::class, 'replaced_by_id');
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function isUsed(): bool
    {
        return $this->used_at !== null;
    }
}
