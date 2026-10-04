<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Histórico de pesquisa de cada utilizador (só com sessão iniciada).
 * Guarda as últimas pesquisas, sem repetidos; o utilizador pode limpá-lo
 * e ele vai no "Descarregar os meus dados" (RGPD).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pesquisas_recentes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('termo', 100);
            $table->timestamps();
            $table->unique(['user_id', 'termo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesquisas_recentes');
    }
};
