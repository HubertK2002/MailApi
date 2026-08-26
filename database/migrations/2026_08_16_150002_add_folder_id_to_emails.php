<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('emails', function (Blueprint $table) {
            // Zakładka, do której należy mail (NULL = „Pozostałe"). Wyliczane przy
            // odbiorze i przeliczane przy zmianie zakładek.
            $table->foreignId('folder_id')->nullable()->after('user_id')->constrained()->nullOnDelete();
            $table->index('folder_id');
        });
    }

    public function down(): void
    {
        Schema::table('emails', function (Blueprint $table) {
            $table->dropConstrainedForeignId('folder_id');
        });
    }
};
