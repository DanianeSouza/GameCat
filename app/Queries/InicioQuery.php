<?php

namespace App\Queries;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Secções temáticas da página inicial (filas de capas com setas).
 *
 * Os dados vêm da RAWG (ver ImportadorRawg::dadosDestaque e guardarTags):
 * popularidade, nota da crítica (Metacritic), nota do público, etiquetas
 * (multiplayer, co-op, free to play), tamanho em disco e prémios.
 * Secções sem jogos não aparecem. Fica em cache 10 minutos.
 */
class InicioQuery
{
    public const CACHE = 'secoes-inicio';

    public const CACHE_FUNDO = 'fundo-capas';

    private const POR_SECCAO = 12;

    private const TAGS_AMIGOS = ['co-op', 'online-co-op', 'local-co-op', 'split-screen', 'cooperative'];

    private const TAGS_MULTIPLAYER = ['multiplayer', 'online-multiplayer', 'local-multiplayer', 'pvp', 'online-pvp', 'mmo'];

    public function __construct(private JogosQuery $jogos)
    {
    }

    /**
     * 8 capas para o fundo decorativo dos cabeçalhos (cache de 10 minutos).
     *
     * @return array<int, string>
     */
    public function capasFundo(): array
    {
        return Cache::remember(self::CACHE_FUNDO, 600, fn () => DB::table('jogos')
            ->whereNotNull('capa')->orderBy('id')->limit(8)->pluck('capa')->all());
    }

    /**
     * @return array<int, array{id: string, titulo: string, subtitulo: string, icone: string, link: string|null, jogos: Collection}>
     */
    public function seccoes(): array
    {
        // A cache só guarda arrays simples (o Laravel não volta a criar objetos
        // guardados em cache, por segurança): os jogos voltam a ser objetos à saída
        $seccoes = Cache::remember(self::CACHE, 600, fn () => array_values(array_filter(array_map(
            fn ($s) => ['jogos' => $s['jogos']->map(fn ($jogo) => array_diff_key((array) $jogo, ['plataformas' => 1]))->all()] + $s,
            $this->montar()
        ), fn ($s) => $s['jogos'] !== [])));

        return array_map(fn ($s) => ['jogos' => collect($s['jogos'])->map(fn ($jogo) => (object) $jogo)] + $s, $seccoes);
    }

    private function montar(): array
    {
        $ano = now()->year;
        $numero = fn ($n) => number_format((int) $n, 0, ',', ' ');

        return [
            $this->seccao('ano', "Melhores de {$ano}", "Os mais jogados lançados este ano", 'sparkles',
                $this->base()->whereYear('jogos.data_lancamento', $ano)->orderByDesc('jogos.popularidade'),
                fn ($j) => $j->metacritic ? ['icone' => 'award', 'texto' => "Metacritic {$j->metacritic}"] : null),

            $this->seccao('android', 'Mais populares no Android', 'Os jogos de telemóvel com mais jogadores', 'smartphone',
                $this->base()->whereExists(fn ($q) => $q->from('jogo_plataforma')
                    ->join('plataformas', 'plataformas.id', 'jogo_plataforma.plataforma_id')
                    ->whereColumn('jogo_plataforma.jogo_id', 'jogos.id')->where('plataformas.familia', 'android'))
                    ->orderByDesc('jogos.popularidade'),
                fn ($j) => $j->popularidade ? ['icone' => 'users', 'texto' => $numero($j->popularidade) . ' jogadores', 'cor' => 'text-cyan'] : null,
                route('plataformas.show', 'android')),

            $this->seccao('amigos', 'Jogar com amigos', 'Cooperativo: online, no sofá ou em ecrã dividido', 'users',
                $this->comTags(self::TAGS_AMIGOS)->orderByDesc('jogos.popularidade'),
                fn () => ['icone' => 'handshake', 'texto' => 'Co-op', 'cor' => 'text-cyan']),

            $this->seccao('multiplayer', 'Multiplayer', 'Para jogar contra outras pessoas', 'swords',
                $this->comTags(self::TAGS_MULTIPLAYER)->orderByDesc('jogos.popularidade'),
                fn () => ['icone' => 'globe', 'texto' => 'Online', 'cor' => 'text-cyan']),

            $this->seccao('gratis', 'Melhores free to play', 'Grátis para começar a jogar', 'gift',
                $this->comTags(['free-to-play'])->orderByDesc('jogos.rating_rawg')->orderByDesc('jogos.popularidade'),
                fn () => ['icone' => 'gift', 'texto' => 'Grátis', 'cor' => 'text-emerald-400']),

            $this->seccao('leves', 'Jogos mais leves', 'Ocupam pouco espaço no PC (requisitos mínimos)', 'feather',
                $this->base()->whereNotNull('jogos.tamanho_gb')->orderBy('jogos.tamanho_gb')->orderByDesc('jogos.popularidade'),
                fn ($j) => ['icone' => 'hard-drive', 'texto' => self::tamanho((float) $j->tamanho_gb), 'cor' => 'text-cyan']),

            $this->seccao('premios', 'Premiados e indicados', 'Jogo do Ano nos The Game Awards', 'trophy',
                $this->base()->whereNotNull('jogos.premios')->orderByRaw("case when jogos.premios like 'Jogo do Ano%' then 0 else 1 end")->orderByDesc('jogos.data_lancamento'),
                fn ($j) => ['icone' => 'trophy', 'texto' => str_starts_with($j->premios, 'Jogo do Ano') ? 'Jogo do Ano ' . substr($j->premios, -4) : 'Indicado ' . substr($j->premios, -4)]),

            $this->seccao('publico', 'Favoritos do público', 'A melhor nota dada pelos jogadores', 'heart',
                $this->base()->where('jogos.avaliacoes_rawg', '>=', 50)->orderByDesc('jogos.rating_rawg')->orderByDesc('jogos.avaliacoes_rawg'),
                fn ($j) => ['icone' => 'star', 'texto' => number_format((float) $j->rating_rawg, 1, ',', '') . ' / 5']),
        ];
    }

    private function seccao(string $id, string $titulo, string $subtitulo, string $icone, Builder $consulta, callable $selo, ?string $link = null): array
    {
        $jogos = $this->jogos->anexarPlataformas($consulta->limit(self::POR_SECCAO)->get())
            ->each(fn ($jogo) => $jogo->selo = $selo($jogo));

        return compact('id', 'titulo', 'subtitulo', 'icone', 'link', 'jogos');
    }

    /** Jogos com capa, com o nome do estúdio. */
    private function base(): Builder
    {
        return DB::table('jogos')
            ->join('estudios', 'jogos.estudio_id', 'estudios.id')
            ->whereNotNull('jogos.capa')
            ->select('jogos.*', 'estudios.nome as estudio_nome');
    }

    /** @param  array<int, string>  $tags */
    private function comTags(array $tags): Builder
    {
        return $this->base()->whereExists(fn ($q) => $q->from('jogo_tag')
            ->whereColumn('jogo_tag.jogo_id', 'jogos.id')->whereIn('jogo_tag.tag', $tags));
    }

    public static function tamanho(float $gb): string
    {
        return $gb < 1 ? round($gb * 1024) . ' MB' : number_format($gb, $gb < 10 ? 1 : 0, ',', '') . ' GB';
    }
}
