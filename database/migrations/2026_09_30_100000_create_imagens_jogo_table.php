<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Galeria de imagens de um jogo (screenshots), além da capa principal
 * já existente em jogos.capa.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('imagens_jogo', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('jogo_id');
            $table->string('caminho');
            $table->foreign('jogo_id')->references('id')->on('jogos')->onDelete('cascade');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('imagens_jogo');
    }
};
