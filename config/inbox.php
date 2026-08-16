<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Konta demo
    |--------------------------------------------------------------------------
    | Jedna instancja obsługuje i admina, i konta demo — widok (admin vs demo)
    | zależy od typu ZALOGOWANEGO konta, nie od osobnego trybu instancji.
    */
    'demo' => [
        // Czy w ogóle można zakładać konta demo (rejestracja tokenem). Widok
        // (admin vs demo) zależy od typu zalogowanego konta, nie od instancji.
        'registration_enabled' => (bool) env('DEMO_REGISTRATION_ENABLED', true),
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
        // Nazwa nadawcy doklejana do maili wysyłanych z kont demo (widoczna od razu
        // w skrzynce odbiorcy, przed otwarciem).
        'sender_name' => env('DEMO_SENDER_NAME', 'Poczta demonstracyjna'),
        // Adres do zgłaszania nadużyć (token :contact w banerze).
        'report_contact' => env('DEMO_REPORT_CONTACT', 'zgloszenia@hkwiecien.pl'),
        // Baner dopisywany na górze treści maili z kont demo. Token :contact zostaje
        // podmieniony na report_contact.
        'send_notice' => env('DEMO_SEND_NOTICE', 'Ta wiadomość pochodzi z aplikacji demonstracyjnej klienta pocztowego, udostępnionej wybranym osobom w celu prezentacji jej działania — wysyłania i odbierania poczty na własną skrzynkę prywatną lub firmową, jako poświadczenie umiejętności i funkcjonowania aplikacji. Jeśli nie jesteś nadawcą tej wiadomości i otrzymałeś ją niespodziewanie, zignoruj ją. Nadużycia możesz zgłosić pod adresem: :contact'),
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
