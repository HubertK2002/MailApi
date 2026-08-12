<?php

namespace App\Http\Controllers;

use App\Models\Email;
use App\Services\InboundEmailFetcher;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentController extends Controller
{
    public function __construct(private readonly InboundEmailFetcher $fetcher) {}

    /**
     * Pośredniczy w pobraniu załącznika: przy pierwszym żądaniu ściąga plik
     * z Resenda na dysk, potem serwuje już z lokalnego Storage.
     */
    public function download(Email $email, string $attachmentId): StreamedResponse
    {
        $attachment = $email->attachments()->findOrFail($attachmentId);

        $path = $this->fetcher->ensureAttachmentDownloaded($attachment);

        return Storage::disk('local')->download(
            $path,
            $attachment->filename,
            ['Content-Type' => $attachment->content_type ?? 'application/octet-stream'],
        );
    }
}
