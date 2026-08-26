<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Email extends Model
{
    protected $fillable = [
        'user_id',
        'folder_id',
        'direction',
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
        'read_at',
    ];

    protected $casts = [
        'to_addresses' => 'array',
        'headers' => 'array',
        'raw_payload' => 'array',
        'received_at' => 'datetime',
        'fetched_at' => 'datetime',
        'read_at' => 'datetime',
    ];

    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function folder(): BelongsTo
    {
        return $this->belongsTo(Folder::class);
    }

    /**
     * Filtr kierunku: inbound (odebrane) / outbound (wysłane).
     */
    public function scopeDirection(Builder $query, ?string $direction): Builder
    {
        if (blank($direction)) {
            return $query;
        }

        return $query->where('direction', $direction);
    }

    /**
     * Ogranicza widoczność maili: konto demo widzi tylko swoje; admin widzi
     * wszystko (w prywatnej instancji nie ma kont demo).
     */
    public function scopeVisible(Builder $query): Builder
    {
        $user = auth()->user();

        if ($user && $user->isDemo()) {
            return $query->where('user_id', $user->id);
        }

        // Admin: główna skrzynka pokazuje tylko pocztę instancji (maile kont demo
        // mają user_id i są tu ukryte — admin ogląda je w osobnym panelu).
        return $query->whereNull('user_id');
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

        $like = '%'.$term.'%';

        // (full-text po treści)  LUB  (podłańcuch w temacie / nadawcy).
        // Grupujemy w domknięciu, żeby OR nie „rozlał się" na inne warunki (widoczność, kierunek).
        return $query->where(function (Builder $q) use ($term, $like) {
            $q->whereRaw("search_vector @@ websearch_to_tsquery('simple', ?)", [$term])
                ->orWhere('subject', 'ILIKE', $like)
                ->orWhere('from_address', 'ILIKE', $like);
        });
    }

    /**
     * Maile należące do konkretnej zakładki.
     */
    public function scopeInFolder(Builder $query, ?string $folderId): Builder
    {
        if (blank($folderId)) {
            return $query;
        }

        return $query->where('folder_id', $folderId);
    }

    /**
     * Maile bez zakładki („Pozostałe").
     */
    public function scopeNoFolder(Builder $query, ?bool $flag): Builder
    {
        if (! $flag) {
            return $query;
        }

        return $query->whereNull('folder_id');
    }
}
