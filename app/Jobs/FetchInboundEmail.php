<?php

namespace App\Jobs;

use App\Models\Email;
use App\Services\InboundEmailFetcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Zachłanne dociągnięcie pełnej treści maila i wszystkich załączników z Resenda,
 * uruchamiane od razu po odebraniu webhooka `email.received`. Działa w tle, żeby
 * nie blokować odpowiedzi 200 dla Resenda.
 */
class FetchInboundEmail implements ShouldQueue
{
    use Queueable;

    /** Liczba prób w razie chwilowych błędów sieci/API. */
    public int $tries = 3;

    /** Odstęp między próbami (sekundy). */
    public int $backoff = 10;

    public function __construct(public int $emailId) {}

    public function handle(InboundEmailFetcher $fetcher): void
    {
        $email = Email::find($this->emailId);

        if (! $email) {
            return; // mail mógł zostać usunięty w międzyczasie
        }

        // 1) Pełna treść (html/text/nagłówki) — uzupełnia też metadane załączników.
        $fetcher->ensureBodyFetched($email);

        // 2) Wszystkie załączniki na dysk (przez Storage).
        foreach ($email->attachments()->get() as $attachment) {
            if (! $attachment->resend_attachment_id) {
                continue;
            }

            try {
                $fetcher->ensureAttachmentDownloaded($attachment);
            } catch (Throwable $e) {
                // Nie przerywamy całości z powodu jednego załącznika — logujemy i lecimy dalej.
                Log::warning('Nie udało się pobrać załącznika', [
                    'email_id' => $email->id,
                    'attachment_id' => $attachment->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }
}
