<?php

namespace App\GraphQL\Resolvers;

use App\Models\AbuseReport;
use App\Models\Email;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;

class AdminQueries
{
    /**
     * Zgłoszenia nadużyć (dla panelu admina). Tylko dla admina.
     */
    public function abuseReports(): Collection
    {
        $this->ensureAdmin();

        return AbuseReport::orderByDesc('created_at')->get();
    }

    /**
     * Lista kont demo (dla panelu admina). Tylko dla admina.
     */
    public function demoAccounts(): Collection
    {
        $this->ensureAdmin();

        return User::where('type', 'demo')
            ->withCount('emails')
            ->orderByDesc('created_at')
            ->get();
    }

    /**
     * Maile konkretnego konta demo (admin ogląda cudzą skrzynkę w panelu).
     */
    public function demoAccountEmails(mixed $root, array $args): Collection
    {
        $this->ensureAdmin();

        return Email::where('user_id', $args['userId'])
            ->orderByDesc('received_at')
            ->get();
    }

    private function ensureAdmin(): void
    {
        $user = auth()->user();

        if (! $user || $user->isDemo()) {
            throw new AuthorizationException('Dostęp tylko dla administratora.');
        }
    }
}
