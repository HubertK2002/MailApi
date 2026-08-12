<?php

namespace App\GraphQL\Resolvers;

use App\Models\Email;
use App\Services\InboundEmailFetcher;

class EmailContent
{
    public function __construct(private readonly InboundEmailFetcher $fetcher) {}

    public function text(Email $email): ?string
    {
        return $this->fetcher->ensureBodyFetched($email)->text_body;
    }

    public function html(Email $email): ?string
    {
        return $this->fetcher->ensureBodyFetched($email)->html_body;
    }
}
