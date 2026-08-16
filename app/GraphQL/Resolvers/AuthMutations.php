<?php

namespace App\GraphQL\Resolvers;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class AuthMutations
{
    /**
     * Logowanie hasłem. Zwraca token Sanctum przy powodzeniu.
     * Po zbyt wielu nieudanych próbach blokuje konto i wysyła kod na email zapasowy.
     */
    public function login(mixed $root, array $args): array
    {
        $user = User::where('email', $args['email'])->first();

        // Nie zdradzamy, czy email istnieje — ta sama odpowiedź co przy złym haśle.
        if (! $user) {
            return $this->result('invalid', 'Nieprawidłowy email lub hasło.');
        }

        // Wygasłe konto demo — logowanie niemożliwe (dane wkrótce zostaną skasowane).
        if ($user->isDemo() && $user->expires_at !== null && $user->expires_at->isPast()) {
            return $this->result('invalid', 'Konto demo wygasło.');
        }

        // Jeśli blokada właśnie wygasła — reset licznika, zanim zaczniemy.
        if ($user->locked_until !== null && $user->locked_until->isPast()) {
            $user->forceFill([
                'failed_login_attempts' => 0,
                'locked_until' => null,
            ])->save();
        }

        if ($user->isLocked()) {
            return $this->result('locked', 'Konto zablokowane. Wpisz kod z emaila zapasowego lub poczekaj.', $user);
        }

        if (Hash::check($args['password'], $user->password)) {
            $user->forceFill([
                'failed_login_attempts' => 0,
                'locked_until' => null,
                'unlock_code' => null,
                'unlock_code_expires_at' => null,
            ])->save();

            return [
                'status' => 'ok',
                'token' => $user->createToken('spa')->plainTextToken,
                'message' => 'Zalogowano.',
                'lockedUntil' => null,
            ];
        }

        // Złe hasło — zwiększ licznik, ewentualnie zablokuj.
        $attempts = $user->failed_login_attempts + 1;
        $max = config('inbox.auth.max_attempts');

        if ($attempts >= $max) {
            $this->lockAndSendCode($user, $attempts);

            return $this->result('locked', 'Za dużo prób. Kod odblokowujący wysłano na email zapasowy.', $user->refresh());
        }

        $user->forceFill(['failed_login_attempts' => $attempts])->save();

        return $this->result('invalid', 'Nieprawidłowy email lub hasło. Pozostało prób: '.($max - $attempts));
    }

    /**
     * Odblokowanie konta kodem wysłanym na email zapasowy.
     */
    public function unlock(mixed $root, array $args): array
    {
        $user = User::where('email', $args['email'])->first();

        if (! $user || ! $user->unlock_code || ! $user->unlock_code_expires_at
            || $user->unlock_code_expires_at->isPast()) {
            return $this->result('invalid', 'Kod nieprawidłowy lub wygasł.');
        }

        if (! Hash::check($args['code'], $user->unlock_code)) {
            return $this->result('invalid', 'Kod nieprawidłowy.');
        }

        $user->forceFill([
            'failed_login_attempts' => 0,
            'locked_until' => null,
            'unlock_code' => null,
            'unlock_code_expires_at' => null,
        ])->save();

        return $this->result('unlocked', 'Konto odblokowane. Możesz się zalogować.');
    }

    private function lockAndSendCode(User $user, int $attempts): void
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $user->forceFill([
            'failed_login_attempts' => $attempts,
            'locked_until' => now()->addMinutes(config('inbox.auth.lock_minutes')),
            'unlock_code' => Hash::make($code),
            'unlock_code_expires_at' => now()->addMinutes(config('inbox.auth.unlock_code_minutes')),
        ])->save();

        if ($user->backup_email) {
            Mail::raw(
                "Twój kod odblokowujący logowanie: {$code}\n\nKod wygasa za "
                .config('inbox.auth.unlock_code_minutes').' minut.',
                fn ($m) => $m->to($user->backup_email)->subject('Kod odblokowujący logowanie'),
            );
        }
    }

    private function result(string $status, string $message, ?User $user = null): array
    {
        return [
            'status' => $status,
            'token' => null,
            'message' => $message,
            'lockedUntil' => $user?->locked_until,
        ];
    }
}
