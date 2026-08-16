<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Token dostępu (invite) dla rekrutera w instancji demo. Ważny ograniczony czas
 * i pozwala założyć określoną liczbę kont demo.
 */
class AccessToken extends Model
{
    protected $fillable = ['token', 'note', 'max_accounts', 'expires_at'];

    protected $casts = [
        'expires_at' => 'datetime',
    ];

    public function accounts(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function isValid(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isFuture();
    }

    public function hasCapacity(): bool
    {
        return $this->accounts()->count() < $this->max_accounts;
    }

    /**
     * Deterministyczny hash tokenu — token trzymamy zahashowany, ale
     * wyszukiwalny (SHA-256), a plaintext pokazujemy tylko przy generowaniu.
     */
    public static function hashToken(string $plain): string
    {
        return hash('sha256', $plain);
    }
}
