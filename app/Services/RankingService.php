<?php

namespace App\Services;

use App\Queries\RankingQuery;
use Illuminate\Support\Facades\DB;

/**
 * Escritas do ranking da zona de descanso (o RankingQuery só lê).
 */
class RankingService
{
    public function guardar(int $userId, string $jogo, int $pontos): void
    {
        DB::table('pontuacoes')->insert([
            'user_id' => $userId, 'jogo' => $jogo, 'pontos' => $pontos, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->podar($userId, $jogo);
    }

    /**
     * Guarda só as MAX_POR_PESSOA melhores partidas de cada pessoa em cada
     * jogo: o ranking usa a melhor, o resto era espaço a crescer para sempre.
     *
     * @return int linhas apagadas
     */
    public function podar(int $userId, string $jogo): int
    {
        $manter = DB::table('pontuacoes')->where(['user_id' => $userId, 'jogo' => $jogo])
            ->orderByDesc('pontos')->orderByDesc('id')->limit(RankingQuery::MAX_POR_PESSOA)->pluck('id');

        return DB::table('pontuacoes')->where(['user_id' => $userId, 'jogo' => $jogo])->whereNotIn('id', $manter)->delete();
    }
}
