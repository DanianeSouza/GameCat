<?php

namespace App\Queries;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Dados do painel /dashboard.
 *
 *  - doUtilizador(): reviews e favoritos de quem tem sessão iniciada;
 *  - estatisticasAdmin(): números globais da plataforma (só admin), com
 *    cache de 5 minutos porque são agregações sobre tabelas inteiras.
 */
class DashboardQuery
{
    /** Mudar a versão (v4, v5...) invalida caches antigas com outro formato. */
    public const CACHE_ESTATISTICAS = 'dashboard.estatisticas_admin.v4';

    public const CACHE_TTL_SEGUNDOS = 300;

    /** Dias mostrados no gráfico "Reviews por dia". */
    public const DIAS_GRAFICO = 30;

    public function __construct(
        private JogosQuery $jogos,
        private EstudiosQuery $estudios,
    ) {
    }

    /**
     * @return array{minhasReviews: Collection<int, object>, meusFavoritos: Collection<int, object>}
     */
    public function doUtilizador(int $utilizadorId): array
    {
        $minhasReviews = DB::table('reviews')
            ->join('jogos', 'reviews.jogo_id', 'jogos.id')
            ->where('reviews.user_id', $utilizadorId)
            ->select('reviews.*', 'jogos.nome as jogo_nome')
            ->orderByDesc('reviews.created_at')
            ->get();

        $meusFavoritos = DB::table('favoritos')
            ->join('jogos', 'favoritos.jogo_id', 'jogos.id')
            ->where('favoritos.user_id', $utilizadorId)
            ->select('jogos.id', 'jogos.nome', 'jogos.capa')
            ->orderByDesc('favoritos.created_at')
            ->get();

        return compact('minhasReviews', 'meusFavoritos');
    }

    /**
     * Totais da plataforma (página inicial e dashboard de admin).
     *
     * @return array{totalUsers: int, totalReviews: int, totalJogos: int, totalEstudios: int}
     */
    public function totais(): array
    {
        return [
            'totalUsers' => DB::table('users')->count(),
            'totalReviews' => DB::table('reviews')->count(),
            'totalJogos' => DB::table('jogos')->count(),
            'totalEstudios' => DB::table('estudios')->count(),
            'totalEditoras' => DB::table('editoras')->count(),
            'totalPlataformas' => DB::table('plataformas')->count(),
        ];
    }

    /**
     * Estatísticas globais (com cache).
     *
     * Autodefensivo: se o valor em cache vier corrompido ou num formato
     * antigo, é ignorado e recalculado, em vez de rebentar a página.
     *
     * @return array<string, mixed>
     */
    public function estatisticasAdmin(): array
    {
        // A cache do Laravel 13 não guarda objetos (serializable_classes):
        // as listas vão como arrays e voltam a ser objetos à saída.
        $guardadas = Cache::get(self::CACHE_ESTATISTICAS);
        $estatisticas = is_array($guardadas) ? self::deArrays($guardadas) : null;

        if (! $this->formatoValido($estatisticas)) {
            $estatisticas = $this->calcular();
            Cache::put(self::CACHE_ESTATISTICAS, self::paraArrays($estatisticas), self::CACHE_TTL_SEGUNDOS);
        }

        return $estatisticas;
    }

    /**
     * Valores vazios com as mesmas chaves, para utilizadores que não são
     * admin (a vista recebe sempre as mesmas variáveis).
     *
     * @return array<string, null>
     */
    public static function estatisticasVazias(): array
    {
        return array_fill_keys([
            'totalUsers', 'totalReviews', 'totalJogos', 'totalEstudios', 'avgRatingGeral',
            'topJogos', 'estudiosEmFoco', 'reviewsPorDia', 'jogosNovosMes',
            'estudiosNovosMes', 'reviewsNovasMes', 'avgRatingDeltaMes',
        ], null);
    }

    /** @return array<string, mixed> */
    private function calcular(): array
    {
        $inicioMes = now()->startOfMonth();
        $novosDesde = fn (string $tabela) => DB::table($tabela)->where('created_at', '>=', $inicioMes)->count();

        return [
            ...$this->totais(),
            'avgRatingGeral' => round((float) DB::table('reviews')->avg('rating'), 1),
            'topJogos' => $this->jogos->maisBemAvaliados(4),
            'estudiosEmFoco' => $this->estudios->comMaisJogos(4),
            'reviewsPorDia' => $this->reviewsPorDia(),
            // Tendências do mês, para as legendas "+N este mês" dos cartões
            'jogosNovosMes' => $novosDesde('jogos'),
            'estudiosNovosMes' => $novosDesde('estudios'),
            'reviewsNovasMes' => $novosDesde('reviews'),
            'avgRatingDeltaMes' => $this->variacaoMediaDoMes($inicioMes),
        ];
    }

    /**
     * Número de reviews criadas em cada um dos últimos DIAS_GRAFICO dias.
     * Os dias sem reviews ficam a 0, para o gráfico não ter buracos.
     *
     * @return array<string, int> ['2026-10-01' => 3, ...]
     */
    private function reviewsPorDia(): array
    {
        $primeiroDia = now()->subDays(self::DIAS_GRAFICO - 1)->startOfDay();

        $contagens = DB::table('reviews')
            ->select(DB::raw('DATE(created_at) as dia'), DB::raw('COUNT(*) as total'))
            ->where('created_at', '>=', $primeiroDia)
            ->groupBy('dia')
            ->pluck('total', 'dia');

        $porDia = [];
        for ($i = self::DIAS_GRAFICO - 1; $i >= 0; $i--) {
            $dia = now()->subDays($i)->format('Y-m-d');
            $porDia[$dia] = (int) ($contagens[$dia] ?? 0);
        }

        return $porDia;
    }

    /**
     * Média das reviews deste mês menos a média das anteriores.
     * Sem reviews de um dos lados não há comparação possível: devolve 0.
     */
    private function variacaoMediaDoMes(\DateTimeInterface $inicioMes): float
    {
        $esteMes = DB::table('reviews')->where('created_at', '>=', $inicioMes)->avg('rating');
        $antes = DB::table('reviews')->where('created_at', '<', $inicioMes)->avg('rating');

        return ($esteMes !== null && $antes !== null) ? round($esteMes - $antes, 1) : 0.0;
    }

    /** Listas de objetos -> arrays simples (para a cache). */
    private static function paraArrays(array $estatisticas): array
    {
        foreach (['topJogos', 'estudiosEmFoco'] as $chave) {
            $estatisticas[$chave] = json_decode(json_encode($estatisticas[$chave]), true);
        }

        return $estatisticas;
    }

    /** Arrays da cache -> Collections de objetos, como a vista espera. */
    private static function deArrays(array $estatisticas): array
    {
        foreach (['topJogos', 'estudiosEmFoco'] as $chave) {
            if (! is_array($estatisticas[$chave] ?? null)) {
                return [];
            }
            $estatisticas[$chave] = collect(json_decode(json_encode($estatisticas[$chave])));
        }

        return $estatisticas;
    }

    /** Confirma que a cache trouxe o formato esperado (e não um objeto corrompido). */
    private function formatoValido(mixed $estatisticas): bool
    {
        return is_array($estatisticas)
            && ($estatisticas['topJogos'] ?? null) instanceof Collection
            && ($estatisticas['estudiosEmFoco'] ?? null) instanceof Collection
            && is_array($estatisticas['reviewsPorDia'] ?? null)
            && is_numeric($estatisticas['jogosNovosMes'] ?? null)
            && is_numeric($estatisticas['avgRatingDeltaMes'] ?? null);
    }
}
