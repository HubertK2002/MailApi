<?php

namespace App\GraphQL\Resolvers;

use App\Models\Email;

class EmailMutations
{
    /**
     * Oznacza wiadomość jako przeczytaną. Działa tylko na mailach widocznych dla
     * konta (konto demo — swoje; admin — poczta instancji), więc nie da się
     * oznaczyć cudzej wiadomości.
     */
    public function markRead(mixed $root, array $args): bool
    {
        Email::visible()
            ->whereNull('read_at')
            ->where('id', $args['id'])
            ->update(['read_at' => now()]);

        return true;
    }
}
