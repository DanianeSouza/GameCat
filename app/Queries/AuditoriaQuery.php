<?php

namespace App\Queries;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * Leitura do registo de auditoria (admin/auditoria). As linhas são
 * gravadas por App\Support\Auditoria::registar().
 */
class AuditoriaQuery
{
    /** Registos com o nome de quem fez a ação, os mais recentes primeiro. */
    public function listar(int $porPagina = 30): LengthAwarePaginator
    {
        return DB::table('registos_auditoria')
            ->leftJoin('users', 'registos_auditoria.user_id', 'users.id')
            ->select('registos_auditoria.*', 'users.name as utilizador_nome')
            ->orderByDesc('registos_auditoria.created_at')
            ->orderByDesc('registos_auditoria.id')
            ->paginate($porPagina);
    }
}
