<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('emails', function (Blueprint $table) {
            // NULL = nieprzeczytany; ustawiony timestamp = przeczytany.
            $table->timestampTz('read_at')->nullable()->after('fetch_status');
        });
    }

    public function down(): void
    {
        Schema::table('emails', function (Blueprint $table) {
            $table->dropColumn('read_at');
        });
    }
};
