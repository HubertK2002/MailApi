<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('emails', function (Blueprint $table) {
            $table->id();

            // Identyfikator maila po stronie Resend — klucz do idempotencji i do
            // dociągania treści przez Received Emails API.
            $table->string('resend_email_id')->unique();

            // Metadane z webhooka email.received (dostępne od razu, bez treści).
            $table->string('from_address');
            $table->jsonb('to_addresses');            // lista odbiorców
            $table->string('subject')->nullable();
            $table->timestampTz('received_at');

            // Treść dociągana leniwie przy pierwszym otwarciu maila (wariant „cache po otwarciu").
            $table->text('text_body')->nullable();
            $table->text('html_body')->nullable();
            $table->jsonb('headers')->nullable();

            // Surowy payload webhooka — na wszelki wypadek / do debugowania.
            $table->jsonb('raw_payload')->nullable();

            // Stan dociągania treści: null = jeszcze nie pobrano, timestamp = pobrano.
            $table->timestampTz('fetched_at')->nullable();
            $table->string('fetch_status')->default('pending'); // pending | fetching | fetched | failed
            $table->text('fetch_error')->nullable();

            $table->timestampsTz();

            $table->index('received_at');
            $table->index('fetch_status');
        });

        // Kolumna pełnotekstowa (Postgres) + indeks GIN do wyszukiwania po treści i temacie.
        DB::statement('ALTER TABLE emails ADD COLUMN search_vector tsvector');
        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION emails_search_vector_update() RETURNS trigger AS $$
            BEGIN
                NEW.search_vector :=
                    setweight(to_tsvector('simple', coalesce(NEW.subject, '')), 'A') ||
                    setweight(to_tsvector('simple', coalesce(NEW.from_address, '')), 'B') ||
                    setweight(to_tsvector('simple', coalesce(NEW.text_body, '')), 'C');
                RETURN NEW;
            END
            $$ LANGUAGE plpgsql;
        SQL);
        DB::statement('CREATE TRIGGER emails_search_vector_trigger BEFORE INSERT OR UPDATE ON emails FOR EACH ROW EXECUTE FUNCTION emails_search_vector_update()');
        DB::statement('CREATE INDEX emails_search_vector_idx ON emails USING GIN (search_vector)');
    }

    public function down(): void
    {
        DB::statement('DROP TRIGGER IF EXISTS emails_search_vector_trigger ON emails');
        DB::statement('DROP FUNCTION IF EXISTS emails_search_vector_update()');
        Schema::dropIfExists('emails');
    }
};
