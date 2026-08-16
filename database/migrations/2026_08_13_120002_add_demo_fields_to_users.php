<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // admin = konto prywatne, demo = konto efemeryczne rekrutera.
            $table->string('type')->default('admin')->after('id');
            // Adres odbiorczy konta demo: <nazwa>@<demo-domain>.
            $table->string('demo_address')->nullable()->unique();
            // Kiedy konto demo (z danymi) wygasa i będzie skasowane.
            $table->timestampTz('expires_at')->nullable();
            // Token, którym założono to konto demo.
            $table->foreignId('access_token_id')->nullable()->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('access_token_id');
            $table->dropColumn(['type', 'demo_address', 'expires_at']);
        });
    }
};
