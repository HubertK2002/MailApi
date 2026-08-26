<?php

namespace App\Http\Controllers;

use App\Jobs\FetchInboundEmail;
use App\Models\Email;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Resend\Client as ResendClient;
use Resend\Exceptions\WebhookSignatureVerificationException;

class ResendWebhookController extends Controller
{
    public function __construct(private readonly ResendClient $resend) {}

    /**
     * Odbiera webhooki z Resenda. Interesuje nas przede wszystkim `email.received`
     * (przychodząca poczta). Payload zawiera tylko metadane — treść dociągamy
     * leniwie przy pierwszym otwarciu maila.
     */
    public function handle(Request $request): JsonResponse
    {
        $rawPayload = $request->getContent();

        // Weryfikacja podpisu Svix. Sekret z panelu Resend > Webhooks.
        try {
            $this->resend->webhooks->verify(
                $rawPayload,
                [
                    'svix-id' => $request->header('svix-id'),
                    'svix-timestamp' => $request->header('svix-timestamp'),
                    'svix-signature' => $request->header('svix-signature'),
                ],
                config('services.resend.webhook_secret'),
            );
        } catch (WebhookSignatureVerificationException $e) {
            Log::warning('Odrzucono webhook Resend: nieprawidłowy podpis', ['error' => $e->getMessage()]);

            return response()->json(['error' => 'invalid signature'], 401);
        }

        $event = $request->json()->all();
        $type = $event['type'] ?? null;

        if ($type === 'email.received') {
            $this->storeReceivedEmail($event);
        }

        // Zawsze potwierdzamy 200, żeby Resend nie ponawiał w nieskończoność
        // eventów, których na razie nie obsługujemy.
        return response()->json(['ok' => true]);
    }

    /**
     * Zapisuje metadane przychodzącego maila. Idempotentnie — Resend potrafi
     * ponowić dostarczenie tego samego eventu.
     */
    private function storeReceivedEmail(array $event): void
    {
        $data = $event['data'] ?? [];

        $email = Email::updateOrCreate(
            ['resend_email_id' => $data['email_id']],
            [
                'user_id' => $this->resolveOwnerId($data),
                'from_address' => $data['from'] ?? '',
                'to_addresses' => $data['to'] ?? [],
                'subject' => $data['subject'] ?? null,
                'received_at' => $event['created_at'] ?? now(),
                'raw_payload' => $event,
                // Treść jeszcze niepobrana — resolver GraphQL dociągnie ją na żądanie.
                'fetch_status' => 'pending',
            ],
        );

        // Metadane załączników są w webhooku (id + filename), ale bez zawartości.
        // Zapisujemy je, żeby lista maili mogła pokazać nazwy plików bez wołania Resenda.
        foreach ($data['attachments'] ?? [] as $attachment) {
            $email->attachments()->updateOrCreate(
                ['resend_attachment_id' => $attachment['id'] ?? null],
                ['filename' => $attachment['filename'] ?? 'attachment'],
            );
        }

        // Przypisz mail do zakładki (po nadawcy/odbiorcy wg reguł właściciela).
        app(\App\Services\FolderClassifier::class)->classify($email);

        // Zachłannie dociągamy pełną treść i załączniki w tle — od razu po webhooku,
        // żeby mail był kompletny w bazie, zanim ktokolwiek go otworzy.
        if ($email->fetch_status !== 'fetched') {
            FetchInboundEmail::dispatch($email->id);
        }
    }

    /**
     * Ustala właściciela maila po adresie odbiorcy: jeśli trafił na adres konta
     * demo — przypisujemy go temu kontu; w przeciwnym razie NULL (skrzynka admina).
     */
    private function resolveOwnerId(array $data): ?int
    {
        $recipients = array_merge($data['to'] ?? [], $data['received_for'] ?? []);

        if (empty($recipients)) {
            return null;
        }

        return User::where('type', 'demo')
            ->whereIn('demo_address', $recipients)
            ->value('id');
    }
}
