<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Tryb instancji
    |--------------------------------------------------------------------------
    | private = prywatna skrzynka (jeden admin, zakładki adresów)
    | demo    = instancja dla osób zewnętrznych (rejestracja tokenem, konta 7 dni)
    */
    'mode' => env('APP_MODE', 'private'),

    /*
    |--------------------------------------------------------------------------
    | Instancja demo
    |--------------------------------------------------------------------------
    */
    'demo' => [
        // Adresy kont demo na wspólnej domenie: <prefix><nazwa>@<domain>
        // (np. demo-jan@hkwiecien.pl) — nie wymaga osobnej domeny w Resend.
        'domain' => env('DEMO_DOMAIN', 'hkwiecien.pl'),
        'address_prefix' => env('DEMO_ADDRESS_PREFIX', 'demo-'),
        // Po ilu dniach konto demo (z danymi) jest kasowane.
        'account_ttl_days' => (int) env('DEMO_ACCOUNT_TTL_DAYS', 7),
        // Ile dni ważny jest token dostępu (invite) dla rekrutera.
        'token_ttl_days' => (int) env('DEMO_TOKEN_TTL_DAYS', 30),
        // Domyślny limit kont na token.
        'default_max_accounts' => (int) env('DEMO_DEFAULT_MAX_ACCOUNTS', 3),
    ],

    /*
    |--------------------------------------------------------------------------
    | Konto administratora (instancja prywatna)
    |--------------------------------------------------------------------------
    | Seeder tworzy/aktualizuje to konto z poniższych wartości.
    */
    'admin' => [
        'name' => env('ADMIN_NAME', 'Admin'),
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
        // Adres zapasowy na kod odblokowujący po zbyt wielu nieudanych próbach.
        'backup_email' => env('ADMIN_BACKUP_EMAIL'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Blokada logowania
    |--------------------------------------------------------------------------
    */
    'auth' => [
        // Po ilu nieudanych próbach konto zostaje zablokowane.
        'max_attempts' => (int) env('AUTH_MAX_ATTEMPTS', 5),
        // Na ile minut blokada (po tym czasie konto samo się odblokowuje).
        'lock_minutes' => (int) env('AUTH_LOCK_MINUTES', 15),
        // Jak długo ważny jest kod odblokowujący wysłany na email zapasowy.
        'unlock_code_minutes' => (int) env('AUTH_UNLOCK_CODE_MINUTES', 15),
    ],

    /*
    |--------------------------------------------------------------------------
    | Skrzynki / zakładki (instancja prywatna)
    |--------------------------------------------------------------------------
    | Adresy odbiorcze pokazywane jako osobne zakładki w kliencie. Klient dokłada
    | automatycznie „Wszystkie" i „Pozostałe" (maile na adresy spoza tej listy).
    */
    'mailboxes' => [
        ['label' => 'Admin', 'address' => 'admin@hkwiecien.pl'],
        ['label' => 'Kontakt', 'address' => 'kontakt@hkwiecien.pl'],
        ['label' => 'Rekrutacja', 'address' => 'rekrutacja@hkwiecien.pl'],
    ],

];
