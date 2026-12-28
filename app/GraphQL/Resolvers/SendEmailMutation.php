<?php

namespace App\GraphQL\Resolvers;

use App\Models\Email;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Resend\Client as ResendClient;
use Throwable;

class SendEmailMutation
{
    private const MAX_FILE_BYTES = 5 * 1024 * 1024;    // 5 MB / plik

    private const MAX_TOTAL_BYTES = 10 * 1024 * 1024;  // 10 MB łącznie

    public function __construct(private readonly ResendClient $resend) {}

    /**
     * Wysyła maila (z załącznikami) przez Resend i zapisuje go do folderu „Wysłane".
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

        // Konta demo: baner w treści + nazwa nadawcy — żeby odbiorca od razu wiedział,
        // że to skrzynka demonstracyjna i nie kojarzył treści z właścicielem domeny.
        $body = $args['body'];
        $html = $args['htmlBody'] ?? null;
        // Edytor zapisuje wyłącznie proste znaczniki i linki z dozwolonym protokołem.
        $unsupported = <<<'REGEX'
            ~<(?!
                /?(?:b|strong|i|em|u|s|strike|div|p|ul|ol|li|br|h[1-6]|blockquote|pre|code|sub|sup|hr)>
                | /a>
                | a[ ]href="(?:https?://|mailto:|tel:)[^"<>\s]+">
            )~x
            REGEX;
        if ($html !== null && preg_match($unsupported, $html) !== 0) {
            return $this->result('error', 'Nieobsługiwane formatowanie wiadomości.');
        }

        if ($html !== null) {
            $html = $this->styleMessage($html);
        }

        $fromField = $from;
        if ($isDemo) {
            $notice = str_replace(
                ':contact',
                (string) config('inbox.demo.report_contact'),
                config('inbox.demo.send_notice'),
            );
            $body = $notice."\n\n———\n\n".$body;
            if ($html !== null) {
                $html = nl2br(e($notice)).'<hr>'.$html;
            }
            $fromField = config('inbox.demo.sender_name').' <'.$from.'>';
        }

        // Załączniki: dekodujemy base64, walidujemy rozmiar.
        [$resendAttachments, $prepared, $error] = $this->prepareAttachments($args['attachments'] ?? []);
        if ($error !== null) {
            return $this->result('error', $error);
        }

        $payload = [
            'from' => $fromField,
            'to' => $to,
            'subject' => $args['subject'],
            'text' => $body,
        ];
        if ($html !== null) {
            $payload['html'] = $html;
        }
        if (! empty($resendAttachments)) {
            $payload['attachments'] = $resendAttachments;
        }

        try {
            $sent = $this->resend->emails->send($payload);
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
            'html_body' => $html,
            'received_at' => now(),
            'fetched_at' => now(),
            'fetch_status' => 'fetched',
            'read_at' => now(), // wysłane nie są „nieprzeczytane"
        ]);

        // Zapisujemy załączniki na dysk, żeby były widoczne i pobieralne w „Wysłanych".
        foreach ($prepared as $i => $p) {
            $path = "attachments/{$email->id}/out-{$i}/".$p['filename'];
            Storage::disk('local')->put($path, $p['raw']);

            $email->attachments()->create([
                'filename' => $p['filename'],
                'content_type' => $p['contentType'],
                'size' => $p['size'],
                'storage_path' => $path,
            ]);
        }

        return [
            'status' => 'ok',
            'message' => 'Wiadomość wysłana.',
            'email' => $email,
        ];
    }

    /**
     * Dekoduje i waliduje załączniki. Zwraca [dlaResenda, doZapisu, błąd|null].
     */
    private function prepareAttachments(array $attachments): array
    {
        $resend = [];
        $prepared = [];
        $total = 0;

        foreach ($attachments as $a) {
            $raw = base64_decode($a['content'] ?? '', true);
            if ($raw === false) {
                return [[], [], 'Nieprawidłowy załącznik: '.($a['filename'] ?? '?').'.'];
            }

            $size = strlen($raw);
            $total += $size;

            if ($size > self::MAX_FILE_BYTES) {
                return [[], [], 'Załącznik „'.$a['filename'].'" jest za duży (max 5 MB).'];
            }
            if ($total > self::MAX_TOTAL_BYTES) {
                return [[], [], 'Łączny rozmiar załączników przekracza 10 MB.'];
            }

            // Resend oczekuje zawartości w base64 (przekazujemy to, co przyszło z klienta).
            $resend[] = ['filename' => $a['filename'], 'content' => $a['content']];
            $prepared[] = [
                'filename' => $a['filename'],
                'contentType' => $a['contentType'] ?? null,
                'raw' => $raw,
                'size' => $size,
            ];
        }

        return [$resend, $prepared, null];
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

    // Klienci pocztowi często zerują marginesy. Po walidacji dodajemy
    // wyłącznie nasze style, bez dopuszczania CSS ze schowka.
    private function styleMessage(string $html): string
    {
        $tags = [
            '<p>' => '<p style="margin:0 0 1em 0">',
            '<ul>' => '<ul style="margin-top:0;margin-bottom:1em">',
            '<ol>' => '<ol style="margin-top:0;margin-bottom:1em">',
        ];
        foreach ([1 => 1.75, 2 => 1.5, 3 => 1.25, 4 => 1.1, 5 => 1, 6 => 1] as $level => $size) {
            $tags["<h{$level}>"] = '<h'.$level.' style="margin:1em 0 0.6em;font-size:'.$size.'em;font-weight:bold">';
        }

        return strtr($html, $tags);
    }

    private function result(string $status, string $message): array
    {
        return ['status' => $status, 'message' => $message, 'email' => null];
    }
}
