<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('email_id')->constrained()->cascadeOnDelete();

            // Identyfikator załącznika po stronie Resend (do Attachments API).
            $table->string('resend_attachment_id')->nullable();

            $table->string('filename');
            $table->string('content_type')->nullable();
            $table->unsignedBigInteger('size')->nullable();

            // Ścieżka pliku w Laravel Storage (dysk 'local' teraz, 's3' w przyszłości bez zmian w kodzie).
            // null = jeszcze nie pobrano na dysk.
            $table->string('storage_path')->nullable();

            $table->timestampsTz();

            $table->index(['email_id', 'resend_attachment_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attachments');
    }
};
