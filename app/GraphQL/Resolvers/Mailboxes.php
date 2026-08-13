<?php

namespace App\GraphQL\Resolvers;

class Mailboxes
{
    /**
     * Skonfigurowane skrzynki (zakładki) z config/inbox.php.
     *
     * @return array<int, array{label: string, address: string}>
     */
    public function list(): array
    {
        return config('inbox.mailboxes', []);
    }
}
