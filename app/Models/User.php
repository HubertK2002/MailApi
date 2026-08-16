<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password', 'backup_email', 'failed_login_attempts', 'locked_until', 'unlock_code', 'unlock_code_expires_at', 'type', 'demo_address', 'expires_at', 'access_token_id'])]
#[Hidden(['password', 'remember_token', 'unlock_code'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Czy konto jest aktualnie zablokowane (za dużo nieudanych prób logowania).
     */
    public function isLocked(): bool
    {
        return $this->locked_until !== null && $this->locked_until->isFuture();
    }

    /**
     * Czy to efemeryczne konto demo (a nie admin).
     */
    public function isDemo(): bool
    {
        return $this->type === 'demo';
    }

    public function emails(): HasMany
    {
        return $this->hasMany(Email::class);
    }

    public function accessToken(): BelongsTo
    {
        return $this->belongsTo(AccessToken::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'locked_until' => 'datetime',
            'unlock_code_expires_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }
}
