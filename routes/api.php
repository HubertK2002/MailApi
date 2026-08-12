<?php

use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\ResendWebhookController;
use Illuminate\Support\Facades\Route;

// Webhook z Resenda (email.received itd.). Bez CSRF/sesji — to trasa API.
Route::post('/webhooks/resend', [ResendWebhookController::class, 'handle']);

// Proxy pobierania załącznika: /api/emails/{email}/attachments/{attachmentId}
Route::get('/emails/{email}/attachments/{attachmentId}', [AttachmentController::class, 'download']);
