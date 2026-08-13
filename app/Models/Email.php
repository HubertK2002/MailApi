<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Email extends Model
{
    protected $fillable = [
        'resend_email_id',
        'from_address',
        'to_addresses',
        'subject',
        'received_at',
        'text_body',
        'html_body',
        'headers',
        'raw_payload',
        'fetched_at',
        'fetch_status',
        'fetch_error',
    ];

    protected $casts = [
        'to_addresses' => 'array',
        'headers' => 'array',
        'raw_payload' => 'array',
        'received_at' => 'datetime',
        'fetched_at' => 'datetime',
    ];

    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class);
    }

    /**
     * Czy treść maila została już dociągnięta z Resenda.
     */
    public function isFetched(): bool
    {
        return $this->fetch_status === 'fetched';
    }

    /**
     * Domyślne sortowanie listy — najnowsze maile na górze.
     */
    public function scopeLatestReceived(Builder $query): Builder
    {
        return $query->orderByDesc('received_at');
    }

    /**
     * Pełnotekstowe wyszukiwanie po indeksie GIN (Postgres).
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        return $query->whereRaw("search_vector @@ websearch_to_tsquery('simple', ?)", [$term]);
    }

    /**
     * Maile zaadresowane na konkretny adres odbiorcy (zakładka jednego adresu).
     * jsonb_exists = funkcyjna forma operatora `?` (unika kolizji z placeholderem PDO).
     */
    public function scopeRecipient(Builder $query, ?string $address): Builder
    {
        if (blank($address)) {
            return $query;
        }

        return $query->whereRaw('jsonb_exists(to_addresses, ?)', [$address]);
    }

    /**
     * Maile NIE zaadresowane na żaden z podanych adresów (zakładka „Pozostałe").
     */
    public function scopeRecipientNotIn(Builder $query, ?array $addresses): Builder
    {
        $addresses = array_values(array_filter($addresses ?? []));

        if (empty($addresses)) {
            return $query;
        }

        $placeholders = implode(',', array_fill(0, count($addresses), '?'));

        return $query->whereRaw("NOT jsonb_exists_any(to_addresses, ARRAY[$placeholders]::text[])", $addresses);
    }
}
