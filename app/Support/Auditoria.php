<?php

namespace App\Support;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Registo de auditoria: grava uma linha sempre que acontece uma ação
 * administrativa ou de moderação (criar/apagar jogos, mudar papéis,
 * apagar reviews de outros...). Consultado em admin/auditoria.
 */
class Auditoria
{
    /**
     * @param  string  $acao  código curto, ex.: "jogo.apagado"
     * @param  string|null  $detalhes  texto legível, ex.: "Jogo #3 (Halo)"
     */
    public static function registar(string $acao, ?string $detalhes = null): void
    {
        DB::table('registos_auditoria')->insert([
            'user_id' => Auth::id(),
            'acao' => $acao,
            'detalhes' => $detalhes,
            'created_at' => now(),
        ]);
    }

    /** Registos com o nome de quem fez a ação, os mais recentes primeiro. */
    public static function listar(int $porPagina = 30): LengthAwarePaginator
    {
        return DB::table('registos_auditoria')
            ->leftJoin('users', 'registos_auditoria.user_id', 'users.id')
            ->select('registos_auditoria.*', 'users.name as utilizador_nome')
            ->orderByDesc('registos_auditoria.created_at')
            ->orderByDesc('registos_auditoria.id')
            ->paginate($porPagina);
    }
}
