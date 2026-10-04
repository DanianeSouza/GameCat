<?php

namespace App\Queries;

use App\Support\Pesquisa;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Leitura das editoras (Ubisoft, EA, Sony, Nintendo...): quem publica os
 * jogos, ao passo que o estúdio é quem os desenvolve.
 */
class EditorasQuery
{
    /** Editoras com ->jogos_count e ->capas, as que têm mais jogos primeiro. */
    public function listar(?string $pesquisa, int $porPagina = 24): LengthAwarePaginator
    {
        $consulta = DB::table('editoras')
            ->join('jogo_editora', 'jogo_editora.editora_id', 'editoras.id')
            ->groupBy('editoras.id', 'editoras.nome')
            ->select('editoras.id', 'editoras.nome', DB::raw('count(jogo_editora.jogo_id) as jogos_count'));

        $pesquisa = trim((string) $pesquisa);
        if (mb_strlen($pesquisa) >= JogosQuery::MIN_LETRAS_PESQUISA) {
            Pesquisa::contem($consulta, 'editoras.nome', $pesquisa);
        }

        $editoras = $consulta->orderByDesc('jogos_count')->orderBy('editoras.nome')->paginate($porPagina)->withQueryString();
        $this->juntarCapas($editoras->getCollection());

        return $editoras;
    }

    /** Uma editora, ou erro 404. */
    public function encontrar(int $id): object
    {
        return DB::table('editoras')->where('id', $id)->firstOrFail();
    }

    /**
     * @param  Collection<int, object>  $editoras
     * @return Collection<int, object>
     */
    private function juntarCapas(Collection $editoras, int $porEditora = 3): Collection
    {
        $capas = DB::table('jogo_editora')
            ->join('jogos', 'jogos.id', 'jogo_editora.jogo_id')
            ->whereIn('jogo_editora.editora_id', $editoras->pluck('id'))
            ->whereNotNull('jogos.capa')
            ->orderBy('jogos.id')
            ->get(['jogo_editora.editora_id', 'jogos.capa'])
            ->groupBy('editora_id');

        return $editoras->each(function ($editora) use ($capas, $porEditora) {
            $editora->capas = $capas->get($editora->id, collect())->take($porEditora)->pluck('capa')->all();
        });
    }
}
