<?php

namespace App\GraphQL\Resolvers;

use App\Models\Attachment;
use Illuminate\Support\Facades\URL;

class AttachmentUrl
{
    /**
     * Podpisany, czasowy URL do pobrania załącznika. Generowany tylko dla maili
     * widocznych dla zalogowanego konta (bo resolver działa na już zescope'owanym
     * mailu), więc autoryzacja jest wymuszona już na etapie zapytania.
     */
    public function url(Attachment $attachment): string
    {
        return URL::temporarySignedRoute(
            'attachments.download',
            now()->addMinutes(30),
            ['email' => $attachment->email_id, 'attachmentId' => $attachment->id],
        );
    }
}
