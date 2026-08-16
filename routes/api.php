<?php

use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ResendWebhookController;
use Illuminate\Support\Facades\Route;

// Webhook z Resenda (email.received itd.). Bez CSRF/sesji — to trasa API.
Route::post('/webhooks/resend', [ResendWebhookController::class, 'handle']);

// Publiczne zgłoszenia nadużyć (np. mail z konta demo). Limit, by nie zalać.
Route::post('/report', [ReportController::class, 'store'])->middleware('throttle:10,1');

// Proxy pobierania załącznika. Podpisany URL (generowany w zapytaniu GraphQL tylko
// dla maili widocznych dla konta) autoryzuje dostęp — bez potrzeby tokenu w linku.
Route::get('/emails/{email}/attachments/{attachmentId}', [AttachmentController::class, 'download'])
    ->name('attachments.download')
    ->middleware('signed');
