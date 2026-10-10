<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Histórico de pesquisa de cada pessoa: as últimas MAXIMO, a mais recente
 * primeiro. Repetir uma pesquisa só a sobe para o topo.
 * A leitura está em PesquisaRapidaQuery::recentes().
 */
class PesquisasRecentesService
{
    public const MAXIMO = 8;

    public function guardar(int $userId, string $termo): void
    {
        $termo = mb_substr(trim(preg_replace('/\s+/', ' ', $termo)), 0, 100);
        if (mb_strlen($termo) < 2) {
            return;
        }

        // Apagar e voltar a inserir põe a pesquisa no topo (id mais recente),
        // mesmo quando duas pesquisas acontecem no mesmo segundo
        DB::transaction(function () use ($userId, $termo) {
            DB::table('pesquisas_recentes')->where('user_id', $userId)->where('termo', $termo)->delete();
            DB::table('pesquisas_recentes')->insertOrIgnore(['user_id' => $userId, 'termo' => $termo, 'created_at' => now(), 'updated_at' => now()]);
        });

        $manter = DB::table('pesquisas_recentes')->where('user_id', $userId)
            ->orderByDesc('id')->limit(self::MAXIMO)->pluck('id');
        DB::table('pesquisas_recentes')->where('user_id', $userId)->whereNotIn('id', $manter)->delete();
    }

    public function limpar(int $userId): void
    {
        DB::table('pesquisas_recentes')->where('user_id', $userId)->delete();
    }
}
