<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Cada utilizador só pode ter UMA review por jogo (auditoria B3).
 *
 * O ReviewController já tratava isto ("atualiza em vez de duplicar"), mas
 * dois pedidos ao mesmo tempo (duplo clique) conseguiam criar duas linhas.
 * A regra "unique" na base de dados torna isso impossível.
 *
 * Antes de criar a regra, apaga duplicados que já existam, ficando só a
 * review mais recente de cada utilizador em cada jogo (sem isto, a
 * migration falharia numa base de dados que já tenha duplicados).
 */
return new class extends Migration
{
    public function up(): void
    {
        $duplicados = DB::table('reviews')
            ->select('user_id', 'jogo_id', DB::raw('MAX(id) as manter'))
            ->groupBy('user_id', 'jogo_id')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($duplicados as $grupo) {
            DB::table('reviews')
                ->where('user_id', $grupo->user_id)
                ->where('jogo_id', $grupo->jogo_id)
                ->where('id', '!=', $grupo->manter)
                ->delete();
        }

        Schema::table('reviews', function (Blueprint $table) {
            $table->unique(['user_id', 'jogo_id']);
        });
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'jogo_id']);
        });
    }
};
