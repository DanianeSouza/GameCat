<?php

namespace App\Queries;

use App\Models\User;
use App\Support\Mascara;
use App\Support\Pesquisa;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\LazyCollection;

/** Leituras de contas de utilizador para a área de administração e para "Seguir". */
class UtilizadoresQuery
{
    public const POR_PAGINA = 50;

    /** Lista da gestão de utilizadores (as contas apagadas vão para o fim), paginada. */
    public function paraAdmin(?string $pesquisa = null): LengthAwarePaginator
    {
        $consulta = DB::table('users')
            ->select('id', 'name', 'email', 'avatar', 'user_type', 'suspenso_em', 'motivo_suspensao', 'anonimizado_em', 'two_factor_confirmed_at')
            ->orderByRaw('anonimizado_em is not null')
            ->orderBy('name');

        $pesquisa = trim((string) $pesquisa);
        if (mb_strlen($pesquisa) >= JogosQuery::MIN_LETRAS_PESQUISA) {
            Pesquisa::contem($consulta, 'name', $pesquisa);
        }

        // O admin só vê o email parcialmente escondido (minimização de dados, RGPD)
        return $consulta->paginate(self::POR_PAGINA)->withQueryString()
            ->through(function (object $u) {
                $u->email = Mascara::email($u->email);

                return $u;
            });
    }

    /** Linhas do CSV de utilizadores (lidas aos poucos, sem carregar tudo para a memória). */
    public function linhasCsv(): LazyCollection
    {
        return DB::table('users')
            ->select('id', 'name', 'email', 'user_type', 'created_at')
            ->orderBy('name')
            ->cursor()
            ->map(fn ($u) => [$u->id, $u->name, $u->email, User::ROTULOS_PAPEL[$u->user_type] ?? 'Normal', $u->created_at]);
    }

    /** Conta alvo de uma ação de administração (id e papel), ou 404. */
    public function alvo(int $id): object
    {
        return DB::table('users')->where('id', $id)->select('id', 'user_type')->first() ?? abort(404);
    }

    /** Conta que se pode seguir (existe e não está suspensa nem apagada), ou 404. */
    public function seguivel(int $id): object
    {
        return DB::table('users')->where('id', $id)->whereNull('suspenso_em')->select('id', 'name')->firstOrFail();
    }
}
