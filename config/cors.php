<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | Klient pocztowy (React SPA) działa na innym adresie niż API, więc
    | przeglądarka wymaga nagłówków CORS. Obejmujemy GraphQL oraz trasy API
    | (webhook, pobieranie załączników).
    |
    */

    'paths' => ['graphql', 'api/*'],

    'allowed_methods' => ['*'],

    // DEV: dowolne źródło. Na produkcji zawęź do adresu klienta, np.
    // ['https://poczta.twojadomena.pl'].
    'allowed_origins' => ['*'],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,

];
