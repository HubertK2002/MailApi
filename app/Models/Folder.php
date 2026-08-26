<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Folder extends Model
{
    protected $fillable = ['user_id', 'label', 'field', 'pattern', 'priority'];

    protected $casts = [
        'priority' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Czy wzorzec pasuje do adresu (wildcard `*`, bez rozróżniania wielkości liter).
     */
    public function matchesAddress(string $address): bool
    {
        return fnmatch($this->pattern, $address, FNM_CASEFOLD);
    }

    /**
     * Szczegółowość reguły = liczba dosłownych znaków (bez `*`).
     * Dokładny adres ma wyższą szczegółowość niż np. „noreply*".
     */
    public function specificity(): int
    {
        return strlen(str_replace('*', '', $this->pattern));
    }
}
