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
        $isDemo = config('inbox.mode') === 'demo';

        return [
            'mode' => config('inbox.mode'),
            'demoDomain' => $isDemo ? config('inbox.demo.domain') : null,
            'demoPrefix' => $isDemo ? config('inbox.demo.address_prefix') : null,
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
