<?php

return [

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
