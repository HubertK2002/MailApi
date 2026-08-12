<?php

namespace App\Services;

use App\Models\Attachment;
use App\Models\Email;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Resend\Client as ResendClient;
use RuntimeException;
use Throwable;

/**
 * Leniwe dociąganie treści przychodzących maili z Resenda i cache'owanie ich u nas
 * (wariant „cache po otwarciu"). Resend trzyma maile tylko 30 dni — po pierwszym
 * otwarciu treść zostaje u nas na stałe.
 */
class InboundEmailFetcher
{
    public function __construct(
        private readonly ResendClient $resend,
        private readonly string $disk = 'local',
    ) {}

    /**
     * Upewnia się, że treść maila jest pobrana z Resenda i zapisana w bazie.
     * Idempotentne: jeśli już pobrano, nie woła Resenda ponownie.
     */
    public function ensureBodyFetched(Email $email): Email
    {
        if ($email->fetch_status === 'fetched') {
            return $email;
        }

        $email->update(['fetch_status' => 'fetching']);

        try {
            $inbound = $this->resend->emails->receiving->get($email->resend_email_id);

            $email->update([
                'text_body' => $inbound->text ?? null,
                'html_body' => $inbound->html ?? null,
                'headers' => $inbound->headers ?? null,
                'fetched_at' => now(),
                'fetch_status' => 'fetched',
                'fetch_error' => null,
            ]);

            // Uzupełniamy metadane załączników (rozmiar, content-type) z pełnej odpowiedzi.
            foreach ($inbound->attachments ?? [] as $attachment) {
                $email->attachments()->updateOrCreate(
                    ['resend_attachment_id' => $attachment['id'] ?? null],
                    [
                        'filename' => $attachment['filename'] ?? 'attachment',
                        'content_type' => $attachment['content_type'] ?? null,
                        'size' => $attachment['size'] ?? null,
                    ],
                );
            }
        } catch (Throwable $e) {
            $email->update([
                'fetch_status' => 'failed',
                'fetch_error' => $e->getMessage(),
            ]);

            throw $e;
        }

        return $email->refresh();
    }

    /**
     * Zwraca ścieżkę pliku załącznika w Storage, pobierając go z Resenda przy
     * pierwszym żądaniu i cache'ując na dysku.
     */
    public function ensureAttachmentDownloaded(Attachment $attachment): string
    {
        if ($attachment->storage_path && Storage::disk($this->disk)->exists($attachment->storage_path)) {
            return $attachment->storage_path;
        }

        $email = $attachment->email;

        // Pobieramy metadane załącznika (zawiera jednorazowy download_url).
        $meta = $this->resend->emails->receiving->attachments->get(
            $email->resend_email_id,
            $attachment->resend_attachment_id,
        );

        $downloadUrl = $meta->download_url ?? null;
        if (! $downloadUrl) {
            throw new RuntimeException('Brak download_url dla załącznika '.$attachment->id);
        }

        $response = Http::get($downloadUrl);
        if (! $response->successful()) {
            throw new RuntimeException('Nie udało się pobrać załącznika z Resenda (HTTP '.$response->status().')');
        }

        $path = "attachments/{$email->id}/{$attachment->id}/".$attachment->filename;
        Storage::disk($this->disk)->put($path, $response->body());

        $attachment->update([
            'storage_path' => $path,
            'content_type' => $attachment->content_type ?? $meta->content_type ?? null,
            'size' => $attachment->size ?? $meta->size ?? null,
        ]);

        return $path;
    }
}
