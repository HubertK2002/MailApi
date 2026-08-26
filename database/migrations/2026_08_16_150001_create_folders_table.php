<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('folders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('label');
            // Po czym dopasowujemy: 'from' (nadawca) albo 'to' (odbiorca).
            $table->string('field');
            // Wzorzec z wildcardem '*', np. noreply* / *@pracuj.pl / dokładny adres.
            $table->string('pattern');
            // Ważność reguły — przy kilku dopasowaniach wygrywa najwyższa.
            $table->integer('priority')->default(0);
            $table->timestampsTz();

            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('folders');
    }
};
