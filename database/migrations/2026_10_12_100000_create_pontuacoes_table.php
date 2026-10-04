<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Pontuações dos jogos da zona de descanso (ranking entre utilizadores). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pontuacoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('jogo', 20);            // corredor | mira
            $table->unsignedInteger('pontos');
            $table->timestamps();
            $table->index(['jogo', 'pontos']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pontuacoes');
    }
};
