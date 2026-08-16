<?php

namespace App\GraphQL\Resolvers;

use App\Models\User;

class Meta
{
    /**
     * Informacja o instancji — klient decyduje, który ekran pokazać
     * (logowanie vs rejestracja demo). Nie wymaga logowania.
     *
     * @return array{mode: string, demoDomain: ?string}
     */
    public function instance(): array
    {
        return [
            'demoRegistrationEnabled' => (bool) config('inbox.demo.registration_enabled'),
            'demoDomain' => config('inbox.demo.domain'),
            'demoPrefix' => config('inbox.demo.address_prefix'),
        ];
    }

    /**
     * Dane zalogowanego konta.
     */
    public function me(): ?User
    {
        return auth()->user();
    }
}
