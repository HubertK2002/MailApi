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
}
