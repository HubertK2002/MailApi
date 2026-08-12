<?php

namespace App\GraphQL\Resolvers;

use App\Models\Email;
use App\Services\InboundEmailFetcher;
use Throwable;

class EmailContent
{
    public function __construct(private readonly InboundEmailFetcher $fetcher) {}

    public function text(Email $email): ?string
    {
        return $this->safeFetch($email)->text_body;
    }

    public function html(Email $email): ?string
    {
        return $this->safeFetch($email)->html_body;
    }

    /**
     * Próbuje dociągnąć treść, ale nie wywraca całego zapytania GraphQL, gdy się
     * nie uda (np. mail nie istnieje już w Resend, minęło 30 dni, albo API padło).
     * W takim wypadku fetcher zapisuje fetch_status=failed, a my zwracamy to, co jest
     * (zwykle null) — klient pokaże pusto zamiast błędu.
     */
    private function safeFetch(Email $email): Email
    {
        try {
            return $this->fetcher->ensureBodyFetched($email);
        } catch (Throwable) {
            return $email->refresh();
        }
    }
}
