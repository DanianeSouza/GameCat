<?php

namespace App\Queries;

use App\Support\Imagens;
use App\Support\Pesquisa;
use App\Support\Plataformas;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Consultas de LEITURA sobre jogos (listas, ficha, comparação, rankings).
 *
 * Os controllers não escrevem SQL: pedem os dados aqui. Assim cada
 * consulta existe uma só vez (o "top de jogos" era repetido na página
 * inicial e no dashboard) e pode ser testada sozinha.
 * As alterações (criar, editar, apagar) estão em App\Services\JogoService.
 */
class JogosQuery
{
    /** Reviews mostradas na ficha do jogo (as mais recentes); a média conta todas. */
    public const MAX_REVIEWS = 100;

    /** Imagens da galeria mostradas na ficha do jogo. */
    public const MAX_GALERIA = 60;

    /** Pesquisa só a partir de 2 letras (as sugestões aparecem também a partir de 2). */
    public const MIN_LETRAS_PESQUISA = 2;

    /** Máximo de jogos lado a lado na página "Comparar". */
    public const MAX_COMPARAR = 4;

    /**
     * Lista paginada com nome do estúdio e média das reviews, aplicando
     * a pesquisa e os filtros que vierem preenchidos.
     *
     * Filtros possíveis: search, genero, pegi, estudio_id (colunas do jogo),
     * familia (ex.: "playstation"), plataforma (slug, ex.: "playstation5"),
     * editora (id) e loja (slug, ex.: "steam").
     *
     * @param  array<string, mixed>  $filtros
     */
    public function listar(array $filtros, int $porPagina = 15): LengthAwarePaginator
    {
        $consulta = $this->baseComEstudio()
            ->leftJoinSub($this->mediasPorJogo(), 'medias', 'medias.jogo_id', 'jogos.id')
            ->addSelect('medias.media_rating');

        $pesquisa = trim((string) ($filtros['search'] ?? ''));
        if (mb_strlen($pesquisa) >= self::MIN_LETRAS_PESQUISA) {
            Pesquisa::contem($consulta, 'jogos.nome', $pesquisa); // igual às sugestões: em qualquer parte do nome
        }

        // Filtros de igualdade: só se aplicam os que vierem preenchidos
        foreach (['genero', 'pegi', 'estudio_id'] as $campo) {
            if (filled($filtros[$campo] ?? null)) {
                $consulta->where("jogos.{$campo}", $filtros[$campo]);
            }
        }

        $this->filtrarRelacoes($consulta, $filtros);

        $this->ordenar($consulta, (string) ($filtros['ordem'] ?? 'nome'));

        $pagina = $consulta->paginate($porPagina)->withQueryString();

        return $pagina->setCollection($this->anexarPlataformas($pagina->getCollection()));
    }

    /** Ordenações possíveis do catálogo (valor do parâmetro ?ordem= → texto no menu). */
    public const ORDENS = [
        'nome' => 'Nome (A-Z)',
        'recentes' => 'Mais recentes',
        'antigos' => 'Mais antigos',
        'avaliacao' => 'Melhor avaliados',
    ];

    private function ordenar(Builder $consulta, string $ordem): void
    {
        match ($ordem) {
            'recentes' => $consulta->orderByDesc('jogos.data_lancamento'),
            'antigos' => $consulta->orderBy('jogos.data_lancamento'),
            // Jogos sem reviews vão para o fim (o "is null" funciona em MySQL e SQLite)
            'avaliacao' => $consulta->orderByRaw('medias.media_rating is null')->orderByDesc('medias.media_rating'),
            default => null,
        };

        $consulta->orderBy('jogos.nome'); // desempate (e ordem por omissão)
    }

    /**
     * Filtros que dependem das tabelas de ligação: só ficam os jogos que
     * TÊM essa família/plataforma/editora/loja (whereExists = "existe uma
     * linha na tabela de ligação para este jogo").
     *
     * @param  array<string, mixed>  $filtros
     */
    private function filtrarRelacoes(Builder $consulta, array $filtros): void
    {
        $familia = $filtros['familia'] ?? null;
        if (filled($familia) && Plataformas::existe((string) $familia)) {
            $consulta->whereExists(fn ($sub) => $sub->from('jogo_plataforma')
                ->join('plataformas', 'plataformas.id', 'jogo_plataforma.plataforma_id')
                ->whereColumn('jogo_plataforma.jogo_id', 'jogos.id')
                ->where('plataformas.familia', $familia));
        }

        if (filled($filtros['plataforma'] ?? null)) {
            $consulta->whereExists(fn ($sub) => $sub->from('jogo_plataforma')
                ->join('plataformas', 'plataformas.id', 'jogo_plataforma.plataforma_id')
                ->whereColumn('jogo_plataforma.jogo_id', 'jogos.id')
                ->where('plataformas.slug', $filtros['plataforma']));
        }

        if (filled($filtros['editora'] ?? null)) {
            $consulta->whereExists(fn ($sub) => $sub->from('jogo_editora')
                ->whereColumn('jogo_editora.jogo_id', 'jogos.id')
                ->where('jogo_editora.editora_id', (int) $filtros['editora']));
        }

        if (filled($filtros['loja'] ?? null)) {
            $consulta->whereExists(fn ($sub) => $sub->from('jogo_loja')
                ->join('lojas', 'lojas.id', 'jogo_loja.loja_id')
                ->whereColumn('jogo_loja.jogo_id', 'jogos.id')
                ->where('lojas.slug', $filtros['loja']));
        }
    }

    /**
     * Junta a cada jogo ->plataformas (nome, slug, familia) e ->familias
     * (ex.: ['pc', 'playstation']), com uma só consulta para a lista toda.
     *
     * @param  Collection<int, object>  $jogos
     * @return Collection<int, object>
     */
    public function anexarPlataformas(Collection $jogos): Collection
    {
        if ($jogos->isEmpty()) {
            return $jogos;
        }

        $ordem = array_flip(array_keys(Plataformas::FAMILIAS));
        $porJogo = DB::table('jogo_plataforma')
            ->join('plataformas', 'plataformas.id', 'jogo_plataforma.plataforma_id')
            ->whereIn('jogo_plataforma.jogo_id', $jogos->pluck('id'))
            ->orderBy('plataformas.nome')
            ->get(['jogo_plataforma.jogo_id', 'plataformas.id', 'plataformas.nome', 'plataformas.slug', 'plataformas.familia'])
            ->groupBy('jogo_id');

        return $jogos->each(function ($jogo) use ($porJogo, $ordem) {
            $jogo->plataformas = ($porJogo[$jogo->id] ?? collect())
                ->sortBy(fn ($p) => [$ordem[$p->familia] ?? 99, $p->nome])->values();
            $jogo->familias = $jogo->plataformas->pluck('familia')->unique()->values()->all();
        });
    }

    /**
     * Valores para os menus de filtro: só géneros e PEGI que já existem
     * em algum jogo (não faz sentido filtrar por um género vazio).
     *
     * @return array{generos: Collection<int, string>, pegis: Collection<int, string>}
     */
    public function opcoesFiltro(): array
    {
        $valoresUsados = fn (string $coluna) => DB::table('jogos')
            ->whereNotNull($coluna)
            ->where($coluna, '!=', '')
            ->distinct()
            ->orderBy($coluna)
            ->pluck($coluna);

        return [
            'generos' => $valoresUsados('genero'),
            'pegis' => $valoresUsados('pegi'),
            // Só plataformas, editoras e lojas com pelo menos um jogo
            'plataformasFiltro' => DB::table('plataformas')
                ->whereExists(fn ($sub) => $sub->from('jogo_plataforma')->whereColumn('jogo_plataforma.plataforma_id', 'plataformas.id'))
                ->orderBy('nome')->get(['nome', 'slug', 'familia']),
            'editorasFiltro' => DB::table('editoras')
                ->whereExists(fn ($sub) => $sub->from('jogo_editora')->whereColumn('jogo_editora.editora_id', 'editoras.id'))
                ->orderBy('nome')->get(['id', 'nome']),
            'lojasFiltro' => DB::table('lojas')
                ->whereExists(fn ($sub) => $sub->from('jogo_loja')->whereColumn('jogo_loja.loja_id', 'lojas.id'))
                ->orderBy('nome')->get(['nome', 'slug']),
        ];
    }

    /**
     * Jogos escolhidos para comparar (no máximo MAX_COMPARAR), cada um
     * com a média das reviews em ->mediaRating.
     *
     * @param  array<int, mixed>  $ids
     * @return Collection<int, object>
     */
    public function paraComparar(array $ids): Collection
    {
        $ids = collect($ids)->filter(fn ($id) => is_numeric($id))->unique()->take(self::MAX_COMPARAR);

        if ($ids->isEmpty()) {
            return collect();
        }

        return $this->anexarPlataformas($this->baseComEstudio()
            ->leftJoinSub($this->mediasPorJogo(), 'medias', 'medias.jogo_id', 'jogos.id')
            ->addSelect('medias.media_rating as mediaRating')
            ->whereIn('jogos.id', $ids)
            ->get());
    }

    /** @return Collection<int, object> Jogos de um estúdio. */
    public function doEstudio(int $estudioId): Collection
    {
        return DB::table('jogos')->where('estudio_id', $estudioId)->orderBy('nome')->get();
    }

    /** Um jogo (sem joins), ou erro 404 se não existir. Traz ->plataformas_ids para o formulário. */
    public function encontrar(int $id): object
    {
        $jogo = DB::table('jogos')->where('id', $id)->firstOrFail();
        $jogo->plataformas_ids = DB::table('jogo_plataforma')->where('jogo_id', $id)->pluck('plataforma_id')->all();

        return $jogo;
    }

    /**
     * Plataformas para as caixas do formulário de jogo, agrupadas por família.
     *
     * @return Collection<string, Collection<int, object>> família → plataformas
     */
    public function plataformasPorFamilia(): Collection
    {
        $ordem = array_flip(array_keys(Plataformas::FAMILIAS));

        return DB::table('plataformas')->orderBy('nome')->get(['id', 'nome', 'familia'])
            ->sortBy(fn ($p) => $ordem[$p->familia] ?? 99)
            ->groupBy('familia');
    }

    /**
     * Tudo o que a ficha pública de um jogo mostra: dados, galeria,
     * reviews com autor, respostas agrupadas por review, média, e — se
     * houver alguém com sessão iniciada — a review dele e se é favorito.
     *
     * @return array<string, mixed> chaves com os mesmos nomes usados na vista jogos.show
     */
    public function ficha(int $id, ?int $utilizadorId): array
    {
        $jogo = $this->baseComEstudio()->where('jogos.id', $id)->firstOrFail();
        $this->anexarPlataformas(collect([$jogo]));

        $editoras = DB::table('jogo_editora')->join('editoras', 'editoras.id', 'jogo_editora.editora_id')
            ->where('jogo_editora.jogo_id', $id)->orderBy('editoras.nome')->get(['editoras.id', 'editoras.nome']);
        $lojas = DB::table('jogo_loja')->join('lojas', 'lojas.id', 'jogo_loja.loja_id')
            ->where('jogo_loja.jogo_id', $id)->orderBy('lojas.nome')->get(['lojas.nome', 'lojas.slug', 'lojas.dominio', 'jogo_loja.url']);

        // Trailers da RAWG (endereços dos vídeos; ver ImportadorRawg::atualizarExtras)
        $videos = DB::table('jogo_videos')->where('jogo_id', $id)->orderBy('id')->get();

        $imagensGaleria = DB::table('imagens_jogo')->where('jogo_id', $id)->orderBy('created_at')->limit(self::MAX_GALERIA)->get();

        // Média e total contados na base de dados (todas as reviews); a
        // lista mostra só as mais recentes, para a página não crescer sem fim
        $resumoReviews = DB::table('reviews')->where('jogo_id', $id)->selectRaw('count(*) as total, avg(rating) as media')->first();
        $totalReviews = (int) $resumoReviews->total;

        $consultaReviews = fn () => DB::table('reviews')
            ->join('users', 'reviews.user_id', 'users.id')
            ->where('jogo_id', $id)
            ->select('reviews.*', 'users.name as username', 'users.avatar as user_avatar', 'users.anonimizado_em as autor_removido');
        $reviews = $consultaReviews()->orderByDesc('reviews.created_at')->limit(self::MAX_REVIEWS)->get();

        // Agrupadas por review_id: a vista só percorre $respostas[$review->id]
        $respostas = DB::table('respostas_review')
            ->join('users', 'respostas_review.user_id', 'users.id')
            ->whereIn('respostas_review.review_id', $reviews->pluck('id'))
            ->select('respostas_review.*', 'users.name as username', 'users.avatar as user_avatar', 'users.anonimizado_em as autor_removido')
            ->orderBy('respostas_review.created_at')
            ->get()
            ->groupBy('review_id');

        $mediaRating = $totalReviews ? round((float) $resumoReviews->media, 1) : null;

        $minhaReview = $utilizadorId
            ? ($reviews->firstWhere('user_id', $utilizadorId) ?? $consultaReviews()->where('reviews.user_id', $utilizadorId)->first())
            : null;

        $ehFavorito = $utilizadorId !== null && DB::table('favoritos')
            ->where(['jogo_id' => $id, 'user_id' => $utilizadorId])
            ->exists();

        $semelhantes = $this->semelhantes($jogo);

        // Visitantes sem sessão leem as reviews, mas não veem quem as escreveu
        if ($utilizadorId === null) {
            $reviews = $reviews->map(self::semAutor(...));
            $respostas = $respostas->map(fn (Collection $grupo) => $grupo->map(self::semAutor(...)));
        }

        return compact('jogo', 'reviews', 'totalReviews', 'respostas', 'mediaRating', 'minhaReview', 'ehFavorito', 'imagensGaleria', 'semelhantes', 'editoras', 'lojas', 'videos');
    }

    public const AUTOR_ANONIMO = 'Membro da comunidade';

    /**
     * Ficheiros no disco (capa, galeria e miniaturas) dos jogos indicados.
     * Lidos antes de apagar os jogos: a base de dados apaga as linhas em
     * cascata, mas os ficheiros têm de ser apagados à parte.
     *
     * @param  array<int>  $idsJogos
     * @return array<int, string>
     */
    public function ficheiros(array $idsJogos): array
    {
        if (empty($idsJogos)) {
            return [];
        }

        $originais = DB::table('jogos')->whereIn('id', $idsJogos)->whereNotNull('capa')->pluck('capa')
            ->merge(DB::table('imagens_jogo')->whereIn('jogo_id', $idsJogos)->pluck('caminho'));

        return $originais->merge($originais->map(fn ($caminho) => Imagens::caminhoMiniatura($caminho)))->all();
    }

    private static function semAutor(object $item): object
    {
        $item->username = self::AUTOR_ANONIMO;
        $item->user_avatar = null;

        return $item;
    }

    /**
     * Jogos parecidos com $jogo: do mesmo estúdio ou do mesmo género.
     * Os do mesmo estúdio aparecem primeiro; o próprio jogo fica de fora.
     *
     * @return Collection<int, object> jogos.* + estudio_nome
     */
    public function semelhantes(object $jogo, int $limite = 8): Collection
    {
        return $this->baseComEstudio()
            ->where('jogos.id', '!=', $jogo->id)
            ->where(function (Builder $consulta) use ($jogo) {
                $consulta->where('jogos.estudio_id', $jogo->estudio_id);
                if ($jogo->genero) {
                    $consulta->orWhere('jogos.genero', $jogo->genero);
                }
            })
            ->orderByRaw('case when jogos.estudio_id = ? then 0 else 1 end', [$jogo->estudio_id])
            ->orderByRaw('case when jogos.capa is null then 1 else 0 end')
            ->orderBy('jogos.id')
            ->limit($limite)
            ->get()
            ->pipe(fn ($lista) => $this->anexarPlataformas($lista));
    }

    /**
     * Jogos para a montra da página inicial: só os que têm capa, pela ordem
     * em que foram importados (a importação traz os mais populares primeiro).
     *
     * @return Collection<int, object> jogos.* + estudio_nome
     */
    public function emDestaque(int $limite = 7): Collection
    {
        return $this->anexarPlataformas($this->baseComEstudio()
            ->whereNotNull('jogos.capa')
            ->orderBy('jogos.id')
            ->limit($limite)
            ->get());
    }

    /**
     * Jogos com a melhor média de avaliação (só entram jogos com reviews).
     * Usado na página inicial (top 3) e no dashboard de admin (top 4).
     *
     * @return Collection<int, object> com id, nome, capa, estudio_nome, media e total_reviews
     */
    public function maisBemAvaliados(int $limite): Collection
    {
        return DB::table('reviews')
            ->join('jogos', 'reviews.jogo_id', 'jogos.id')
            ->join('estudios', 'jogos.estudio_id', 'estudios.id')
            ->select(
                'jogos.id',
                'jogos.nome',
                'jogos.capa',
                'estudios.nome as estudio_nome',
                DB::raw('avg(reviews.rating) as media'),
                DB::raw('count(reviews.id) as total_reviews')
            )
            ->groupBy('jogos.id', 'jogos.nome', 'jogos.capa', 'estudios.nome')
            ->orderByDesc('media')
            ->limit($limite)
            ->get();
    }

    /**
     * Linhas para o CSV de jogos (lista completa, sem filtros).
     *
     * @return \Generator<int, array<int, mixed>>
     */
    public function linhasCsv(): \Generator
    {
        // cursor(): lê um jogo de cada vez, sem carregar a tabela toda em memória
        // group_concat existe em MySQL e em SQLite: junta as plataformas num só texto
        $plataformas = DB::table('jogo_plataforma')->join('plataformas', 'plataformas.id', 'jogo_plataforma.plataforma_id')
            ->whereColumn('jogo_plataforma.jogo_id', 'jogos.id')
            ->selectRaw('group_concat(plataformas.nome)');

        foreach ($this->baseComEstudio()->selectSub($plataformas, 'plataformas_texto')->orderBy('jogos.nome')->cursor() as $jogo) {
            yield [$jogo->id, $jogo->nome, $jogo->estudio_nome, $jogo->genero, str_replace(',', ', ', (string) $jogo->plataformas_texto), $jogo->pegi, $jogo->data_lancamento];
        }
    }

    /** jogos.* + nome do estúdio: o ponto de partida de quase todas as consultas. */
    private function baseComEstudio(): Builder
    {
        return DB::table('jogos')
            ->join('estudios', 'jogos.estudio_id', 'estudios.id')
            ->select('jogos.*', 'estudios.nome as estudio_nome');
    }

    /** Subconsulta: média das reviews de cada jogo (jogo_id, media_rating). */
    private function mediasPorJogo(): Builder
    {
        return DB::table('reviews')
            ->select('jogo_id', DB::raw('avg(rating) as media_rating'))
            ->groupBy('jogo_id');
    }
}
