<?php

namespace App\GraphQL\Resolvers;

use App\Models\Email;
use Illuminate\Support\Facades\Log;
use Resend\Client as ResendClient;
use Throwable;

class SendEmailMutation
{
    public function __construct(private readonly ResendClient $resend) {}

    /**
     * Wysyła maila przez Resend i zapisuje go do folderu „Wysłane".
     * Nadawca: konto demo — własny adres; admin — wybrany z dozwolonych.
     */
    public function send(mixed $root, array $args): array
    {
        $user = auth()->user();

        $from = $this->resolveFrom($user, $args['from'] ?? null);
        if ($from === null) {
            return $this->result('error', 'Niedozwolony adres nadawcy.');
        }

        $to = array_values(array_filter($args['to']));
        if (empty($to)) {
            return $this->result('error', 'Podaj co najmniej jednego odbiorcę.');
        }

        try {
            $sent = $this->resend->emails->send([
                'from' => $from,
                'to' => $to,
                'subject' => $args['subject'],
                'text' => $args['body'],
            ]);
        } catch (Throwable $e) {
            Log::warning('Wysyłka maila nieudana', ['error' => $e->getMessage()]);

            return $this->result('error', 'Nie udało się wysłać: '.$e->getMessage());
        }

        $email = Email::create([
            'user_id' => $user->isDemo() ? $user->id : null,
            'direction' => 'outbound',
            'resend_email_id' => $sent->id,
            'from_address' => $from,
            'to_addresses' => $to,
            'subject' => $args['subject'],
            'text_body' => $args['body'],
            'received_at' => now(),
            'fetched_at' => now(),
            'fetch_status' => 'fetched',
        ]);

        return [
            'status' => 'ok',
            'message' => 'Wiadomość wysłana.',
            'email' => $email,
        ];
    }

    /**
     * Ustala i waliduje adres nadawcy.
     */
    private function resolveFrom(mixed $user, ?string $requested): ?string
    {
        if ($user->isDemo()) {
            return $user->demo_address;
        }

        $allowed = collect(config('inbox.mailboxes'))
            ->pluck('address')
            ->push(config('inbox.admin.email'))
            ->filter()
            ->values()
            ->all();

        if ($requested === null) {
            return $allowed[0] ?? config('inbox.admin.email');
        }

        return in_array($requested, $allowed, true) ? $requested : null;
    }

    private function result(string $status, string $message): array
    {
        return ['status' => $status, 'message' => $message, 'email' => null];
    }
}
