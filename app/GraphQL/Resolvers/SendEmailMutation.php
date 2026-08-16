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

        $isDemo = $user->isDemo();

        // Konta demo: baner w treści + nazwa nadawcy „Konto testowe (demo)" —
        // żeby odbiorca od razu (przed otwarciem) wiedział, że to skrzynka testowa
        // i nie kojarzył treści z właścicielem domeny.
        $body = $args['body'];
        $fromField = $from;
        if ($isDemo) {
            $notice = str_replace(
                ':contact',
                (string) config('inbox.demo.report_contact'),
                config('inbox.demo.send_notice'),
            );
            $body = $notice."\n\n———\n\n".$body;
            $fromField = config('inbox.demo.sender_name').' <'.$from.'>';
        }

        try {
            $sent = $this->resend->emails->send([
                'from' => $fromField,
                'to' => $to,
                'subject' => $args['subject'],
                'text' => $body,
            ]);
        } catch (Throwable $e) {
            Log::warning('Wysyłka maila nieudana', ['error' => $e->getMessage()]);

            return $this->result('error', 'Nie udało się wysłać: '.$e->getMessage());
        }

        $email = Email::create([
            'user_id' => $isDemo ? $user->id : null,
            'direction' => 'outbound',
            'resend_email_id' => $sent->id,
            'from_address' => $from,
            'to_addresses' => $to,
            'subject' => $args['subject'],
            'text_body' => $body,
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
