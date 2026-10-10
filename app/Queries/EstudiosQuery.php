<?php

namespace App\Queries;

use App\Support\Pesquisa;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Leituras sobre estúdios. As alterações estão em EstudioService.
 */
class EstudiosQuery
{
    /** Cache da lista para menus; limpa em CachesCatalogo::limpar(). */
    public const CACHE_MENUS = 'estudios.lista_completa.v3';

    /**
     * Todos os estúdios por ordem alfabética, para os menus de seleção
     * (formulários de jogos e filtro do catálogo). Fica 1 hora em cache.
     *
     * A cache do Laravel 13 não guarda objetos: guarda-se um array de
     * arrays e devolve-se como objetos, que é o que as vistas usam.
     *
     * @return Collection<int, object>
     */
    public function paraMenus(): Collection
    {
        $linhas = Cache::get(self::CACHE_MENUS);

        if (! is_array($linhas)) {
            $linhas = DB::table('estudios')->orderBy('nome')->get()->map(fn ($estudio) => (array) $estudio)->all();
            Cache::put(self::CACHE_MENUS, $linhas, 3600);
        }

        return collect($linhas)->map(fn ($estudio) => (object) $estudio);
    }

    /**
     * Lista paginada com o número
     * de jogos de cada estúdio e pesquisa em qualquer parte do nome.
     */
    public function listar(?string $pesquisa, int $porPagina = 18): LengthAwarePaginator
    {
        $consulta = $this->comContagemDeJogos()->addSelect('estudios.localizacao')->groupBy('estudios.localizacao');

        $pesquisa = trim((string) $pesquisa);
        if (mb_strlen($pesquisa) >= JogosQuery::MIN_LETRAS_PESQUISA) {
            Pesquisa::contem($consulta, 'estudios.nome', $pesquisa);
        }

        $estudios = $consulta->orderBy('estudios.nome')->paginate($porPagina)->withQueryString();
        $this->juntarCapas($estudios->getCollection());

        return $estudios;
    }

    /**
     * Estúdios para a página inicial: os que têm mais jogos primeiro, cada
     * um com as capas de alguns jogos (->capas) para o cartão em mosaico.
     *
     * @return Collection<int, object>
     */
    public function destaques(int $limite = 12): Collection
    {
        $estudios = $this->comContagemDeJogos()
            ->orderByDesc('jogos_count')
            ->orderBy('estudios.nome')
            ->limit($limite)
            ->get();

        return $this->juntarCapas($estudios);
    }

    /**
     * Acrescenta a cada estúdio ->capas: até $porEstudio capas dos seus
     * jogos. Os estúdios não têm logótipo (a RAWG não os fornece), por isso
     * os cartões mostram o trabalho deles. Uma só consulta para a lista toda.
     *
     * @param  Collection<int, object>  $estudios
     * @return Collection<int, object>
     */
    public function juntarCapas(Collection $estudios, int $porEstudio = 3): Collection
    {
        $capas = DB::table('jogos')
            ->whereIn('estudio_id', $estudios->pluck('id'))
            ->whereNotNull('capa')
            ->orderBy('id')
            ->get(['estudio_id', 'capa'])
            ->groupBy('estudio_id');

        return $estudios->each(function ($estudio) use ($capas, $porEstudio) {
            $estudio->capas = $capas->get($estudio->id, collect())->take($porEstudio)->pluck('capa')->all();
        });
    }

    /** @return Collection<int, object> Estúdios com mais jogos (dashboard de admin). */
    public function comMaisJogos(int $limite = 4): Collection
    {
        return $this->comContagemDeJogos()->orderByDesc('jogos_count')->limit($limite)->get();
    }

    /** @return Collection<int, int> IDs dos estúdios que o utilizador segue (vazio para visitantes). */
    public function seguidosPor(?int $utilizadorId): Collection
    {
        if (! $utilizadorId) {
            return collect();
        }

        return DB::table('seguidores_estudio')->where('user_id', $utilizadorId)->pluck('estudio_id');
    }

    /** Um estúdio, ou erro 404 se não existir. */
    public function encontrar(int $id): object
    {
        return DB::table('estudios')->where('id', $id)->firstOrFail();
    }

    /** id, nome, logo e jogos_count de cada estúdio (inclui estúdios sem jogos). */
    private function comContagemDeJogos(): Builder
    {
        return DB::table('estudios')
            ->leftJoin('jogos', 'estudios.id', 'jogos.estudio_id')
            ->select('estudios.id', 'estudios.nome', 'estudios.logo', DB::raw('count(jogos.id) as jogos_count'))
            ->groupBy('estudios.id', 'estudios.nome', 'estudios.logo');
    }
}
