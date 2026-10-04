<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Identificador do registo na API RAWG (rawg.io), para a importação
 * (php artisan jogos:importar) saber que estúdio/jogo já existe e
 * atualizá-lo em vez de o duplicar. Fica null nos registos criados à mão.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('estudios', function (Blueprint $table) {
            $table->unsignedBigInteger('rawg_id')->nullable()->unique()->after('id');
        });

        Schema::table('jogos', function (Blueprint $table) {
            $table->unsignedBigInteger('rawg_id')->nullable()->unique()->after('id');
        });
    }

    public function down(): void
    {
        Schema::table('jogos', fn (Blueprint $table) => $table->dropColumn('rawg_id'));
        Schema::table('estudios', fn (Blueprint $table) => $table->dropColumn('rawg_id'));
    }
};
