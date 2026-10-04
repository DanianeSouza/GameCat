<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Dados da RAWG para as secções da página inicial:
 *  - metacritic: nota da crítica (0-100);
 *  - rating_rawg / avaliacoes_rawg: nota média do público na RAWG (0-5) e
 *    quantas pessoas votaram;
 *  - popularidade: quantos jogadores da RAWG têm o jogo na coleção ("added");
 *  - tamanho_gb: espaço em disco mínimo (lido dos requisitos de PC);
 *  - premios: ex. "Jogo do Ano · The Game Awards 2023" (preenchido
 *    automaticamente para os vencedores/indicados conhecidos, ou pelo admin).
 * jogo_tag: etiquetas úteis da RAWG (multiplayer, co-op, free-to-play...).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jogos', function (Blueprint $table) {
            $table->unsignedTinyInteger('metacritic')->nullable();
            $table->decimal('rating_rawg', 3, 2)->nullable();
            $table->unsignedInteger('avaliacoes_rawg')->nullable();
            $table->unsignedInteger('popularidade')->nullable()->index();
            $table->decimal('tamanho_gb', 6, 1)->nullable();
            $table->string('premios', 200)->nullable();
        });

        Schema::create('jogo_tag', function (Blueprint $table) {
            $table->foreignId('jogo_id')->constrained('jogos')->cascadeOnDelete();
            $table->string('tag', 40)->index();
            $table->primary(['jogo_id', 'tag']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jogo_tag');
        Schema::table('jogos', function (Blueprint $table) {
            $table->dropColumn(['metacritic', 'rating_rawg', 'avaliacoes_rawg', 'popularidade', 'tamanho_gb', 'premios']);
        });
    }
};
