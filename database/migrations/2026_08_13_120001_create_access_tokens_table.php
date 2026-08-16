<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('access_tokens', function (Blueprint $table) {
            $table->id();
            // Token dostępu (invite) dla rekrutera — przechowywany jako hash SHA-256.
            $table->string('token', 64)->unique();
            // Dla kogo / notatka.
            $table->string('note')->nullable();
            // Ile kont demo można założyć na ten token.
            $table->unsignedSmallInteger('max_accounts');
            // Do kiedy token ważny.
            $table->timestampTz('expires_at');
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('access_tokens');
    }
};
