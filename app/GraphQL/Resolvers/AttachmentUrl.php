<?php

namespace App\GraphQL\Resolvers;

use App\Models\Attachment;

class AttachmentUrl
{
    public function url(Attachment $attachment): string
    {
        return url("/api/emails/{$attachment->email_id}/attachments/{$attachment->id}");
    }
}
