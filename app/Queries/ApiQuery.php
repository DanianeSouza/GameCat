<?php

namespace App\Queries;

use App\Support\Imagens;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Leituras da API REST (routes/api.php) com uma lista FECHADA de campos.
 *
 * Antes a API devolvia "jogos.*" e "estudios.*": caminhos internos do disco,
 * rawg_id, popularidade, cor... e qualquer coluna nova que se acrescentasse
 * à tabela passava a sair na API sem ninguém dar por isso. Agora só sai o
 * que está aqui (o mesmo princípio de User::CAMPOS_API).
 */
class ApiQuery
{
    private const CAMPOS_JOGO = ['jogos.id', 'jogos.nome', 'jogos.descricao', 'jogos.data_lancamento', 'jogos.genero',
        'jogos.pegi', 'jogos.metacritic', 'jogos.capa', 'jogos.estudio_id', 'estudios.nome as estudio_nome'];

    public function __construct(private JogosQuery $jogos)
    {
    }

    public function jogos(int $porPagina = 15): LengthAwarePaginator
    {
        $pagina = $this->baseJogos()->orderBy('jogos.nome')->paginate($porPagina);

        return $pagina->setCollection($this->formatar($pagina->getCollection()));
    }

    public function jogo(int $id): ?array
    {
        $jogo = $this->baseJogos()->where('jogos.id', $id)->first();

        return $jogo ? $this->formatar(collect([$jogo]))->first() : null;
    }

    /**
     * Jogos pelos ids que a pesquisa (Scout) encontrou, pela mesma ordem.
     *
     * @param  array<int, int>  $ids
     * @return Collection<int, array<string, mixed>>
     */
    public function jogosPorIds(array $ids): Collection
    {
        $porId = $this->formatar($this->baseJogos()->whereIn('jogos.id', $ids)->get())->keyBy('id');

        return collect($ids)->map(fn ($id) => $porId[$id] ?? null)->filter()->values();
    }

    public function estudios(int $porPagina = 15): LengthAwarePaginator
    {
        $pagina = DB::table('estudios')->select('id', 'nome', 'localizacao', 'logo')->orderBy('nome')->paginate($porPagina);

        return $pagina->setCollection($pagina->getCollection()->map(fn ($e) => $this->estudio($e)));
    }

    public function estudioPorId(int $id): ?array
    {
        $estudio = DB::table('estudios')->where('id', $id)->select('id', 'nome', 'localizacao', 'logo')->first();

        return $estudio ? $this->estudio($estudio) : null;
    }

    private function baseJogos(): \Illuminate\Database\Query\Builder
    {
        return DB::table('jogos')->join('estudios', 'jogos.estudio_id', 'estudios.id')->select(self::CAMPOS_JOGO);
    }

    /** @return Collection<int, array<string, mixed>> */
    private function formatar(Collection $jogos): Collection
    {
        return $this->jogos->anexarPlataformas($jogos)->map(fn ($jogo) => [
            'id' => $jogo->id,
            'nome' => $jogo->nome,
            'descricao' => $jogo->descricao,
            'data_lancamento' => $jogo->data_lancamento,
            'genero' => $jogo->genero,
            'pegi' => $jogo->pegi,
            'metacritic' => $jogo->metacritic,
            // Endereço público da capa, não o caminho no disco do servidor
            'capa' => $jogo->capa ? asset('storage/' . $jogo->capa) : null,
            'estudio' => ['id' => $jogo->estudio_id, 'nome' => $jogo->estudio_nome],
            'plataformas' => $jogo->plataformas->map(fn ($p) => ['nome' => $p->nome, 'slug' => $p->slug, 'familia' => $p->familia])->values(),
        ])->values();
    }

    /** @return array<string, mixed> */
    private function estudio(object $estudio): array
    {
        return [
            'id' => $estudio->id,
            'nome' => $estudio->nome,
            'localizacao' => $estudio->localizacao,
            'logo' => $estudio->logo ? Imagens::urlMiniatura($estudio->logo) : null,
        ];
    }
}
