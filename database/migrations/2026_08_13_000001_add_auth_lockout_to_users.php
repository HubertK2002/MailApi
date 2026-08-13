<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Adres zapasowy, na który idzie kod odblokowujący po zbyt wielu próbach.
            $table->string('backup_email')->nullable()->after('email');

            // Licznik nieudanych prób i moment, do którego konto jest zablokowane.
            $table->unsignedSmallInteger('failed_login_attempts')->default(0);
            $table->timestampTz('locked_until')->nullable();

            // Kod odblokowujący (hash) i jego ważność.
            $table->string('unlock_code')->nullable();
            $table->timestampTz('unlock_code_expires_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'backup_email',
                'failed_login_attempts',
                'locked_until',
                'unlock_code',
                'unlock_code_expires_at',
            ]);
        });
    }
};
