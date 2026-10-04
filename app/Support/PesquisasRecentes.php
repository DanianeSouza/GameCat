<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Histórico de pesquisa por utilizador: as últimas MAXIMO pesquisas, a mais
 * recente primeiro. Repetir uma pesquisa só a sobe para o topo.
 */
class PesquisasRecentes
{
    public const MAXIMO = 8;

    public static function guardar(int $userId, string $termo): void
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

        // Mantém só as mais recentes
        $manter = DB::table('pesquisas_recentes')->where('user_id', $userId)
            ->orderByDesc('id')->limit(self::MAXIMO)->pluck('id');
        DB::table('pesquisas_recentes')->where('user_id', $userId)->whereNotIn('id', $manter)->delete();
    }

    /** @return array<int, string> */
    public static function listar(int $userId): array
    {
        return DB::table('pesquisas_recentes')->where('user_id', $userId)
            ->orderByDesc('id')->limit(self::MAXIMO)->pluck('termo')->all();
    }

    public static function limpar(int $userId): void
    {
        DB::table('pesquisas_recentes')->where('user_id', $userId)->delete();
    }
}
