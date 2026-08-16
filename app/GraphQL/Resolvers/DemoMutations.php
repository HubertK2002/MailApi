<?php

namespace App\GraphQL\Resolvers;

use App\Models\AccessToken;
use App\Models\User;

class DemoMutations
{
    /**
     * Rejestracja efemerycznego konta demo na podstawie tokenu dostępu.
     * Tworzy adres <nazwa>@<demo-domain> i zwraca token logowania.
     */
    public function register(mixed $root, array $args): array
    {
        if (! config('inbox.demo.registration_enabled')) {
            return $this->result('invalid', 'Zakładanie kont demo jest wyłączone.');
        }

        $token = AccessToken::where('token', AccessToken::hashToken($args['accessToken']))->first();

        if (! $token || ! $token->isValid()) {
            return $this->result('invalid', 'Token dostępu nieprawidłowy lub wygasł.');
        }

        if (! $token->hasCapacity()) {
            return $this->result('invalid', 'Limit kont dla tego tokenu został wyczerpany.');
        }

        $name = strtolower(trim($args['name']));

        if (! preg_match('/^[a-z0-9._-]{3,32}$/', $name)) {
            return $this->result('invalid', 'Nazwa: 3–32 znaki (litery, cyfry, . _ -).');
        }

        $address = config('inbox.demo.address_prefix').$name.'@'.config('inbox.demo.domain');

        if (User::where('demo_address', $address)->exists()) {
            return $this->result('invalid', 'Ten adres jest zajęty — wybierz inną nazwę.');
        }

        $user = User::create([
            'name' => $name,
            'email' => $address,
            'password' => $args['password'],
            'type' => 'demo',
            'demo_address' => $address,
            'expires_at' => now()->addDays(config('inbox.demo.account_ttl_days')),
            'access_token_id' => $token->id,
        ]);

        return [
            'status' => 'ok',
            'token' => $user->createToken('spa')->plainTextToken,
            'message' => "Konto gotowe: {$address}",
            'lockedUntil' => null,
        ];
    }

    private function result(string $status, string $message): array
    {
        return ['status' => $status, 'token' => null, 'message' => $message, 'lockedUntil' => null];
    }
}
