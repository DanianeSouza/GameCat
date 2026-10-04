<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * - jogo_loja.url: link direto para a página do jogo em cada loja
 *   (Steam, PlayStation Store, Google Play...), para o utilizador ir jogar.
 * - jogo_videos: trailers da RAWG (vídeos mp4 alojados pela RAWG; aqui só
 *   ficam os endereços, não se descarregam os vídeos).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jogo_loja', function (Blueprint $table) {
            $table->string('url', 500)->nullable();
        });

        Schema::create('jogo_videos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jogo_id')->constrained('jogos')->cascadeOnDelete();
            $table->unsignedBigInteger('rawg_id')->nullable();
            $table->string('nome', 150);
            $table->string('imagem', 500)->nullable(); // pré-visualização (poster)
            $table->string('url_480', 500)->nullable();
            $table->string('url_max', 500)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jogo_videos');
        Schema::table('jogo_loja', function (Blueprint $table) {
            $table->dropColumn('url');
        });
    }
};
