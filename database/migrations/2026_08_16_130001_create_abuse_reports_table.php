<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('abuse_reports', function (Blueprint $table) {
            $table->id();
            // Identyfikator zgłaszanej wiadomości (jeśli podano).
            $table->string('reported_email_id')->nullable();
            // Krótki powód / kategoria.
            $table->string('reason');
            // Opis zgłoszenia.
            $table->text('details')->nullable();
            // Jak skontaktować się ze zgłaszającym (opcjonalnie).
            $table->string('reporter_contact')->nullable();
            // IP zgłaszającego (do namierzania nadużyć samego formularza).
            $table->string('reporter_ip')->nullable();
            // Czy admin już obsłużył zgłoszenie.
            $table->boolean('resolved')->default(false);
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('abuse_reports');
    }
};
