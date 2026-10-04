<?php

namespace App\Queries;

use App\Support\Plataformas;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Leitura das secções de plataformas (Mobile, PC, Consolas): quantos jogos
 * tem cada família, capas para os cartões e as plataformas de cada uma.
 */
class PlataformasQuery
{
    /**
     * Uma linha por família (android, ios, pc, playstation, xbox, nintendo,
     * outra), com ->total (jogos), ->capas (até 3) e ->plataformas.
     * Famílias sem jogos ficam de fora, exceto se $incluirVazias.
     *
     * @return Collection<string, object> família → dados
     */
    public function familias(bool $incluirVazias = false): Collection
    {
        $totais = DB::table('jogo_plataforma')
            ->join('plataformas', 'plataformas.id', 'jogo_plataforma.plataforma_id')
            ->groupBy('plataformas.familia')
            ->selectRaw('plataformas.familia, count(distinct jogo_plataforma.jogo_id) as total')
            ->pluck('total', 'familia');

        return collect(Plataformas::FAMILIAS)
            ->map(fn ($dados, $familia) => (object) [
                'familia' => $familia,
                'nome' => $dados['nome'],
                'seccao' => $dados['seccao'],
                'icone' => $dados['icone'],
                'total' => (int) ($totais[$familia] ?? 0),
            ])
            ->filter(fn ($linha) => $incluirVazias || $linha->total > 0)
            ->each(function ($linha) {
                $linha->capas = $this->capasDaFamilia($linha->familia);
            });
    }

    /**
     * Plataformas de uma família com o número de jogos de cada uma
     * (ex.: PlayStation → PS5 12, PS4 30).
     *
     * @return Collection<int, object{nome: string, slug: string, total: int}>
     */
    public function plataformasDaFamilia(string $familia): Collection
    {
        return DB::table('plataformas')
            ->join('jogo_plataforma', 'jogo_plataforma.plataforma_id', 'plataformas.id')
            ->where('plataformas.familia', $familia)
            ->groupBy('plataformas.id', 'plataformas.nome', 'plataformas.slug')
            ->select('plataformas.nome', 'plataformas.slug', DB::raw('count(*) as total'))
            ->orderByDesc('total')
            ->get();
    }

    /** @return array<int, string> caminhos de até $quantas capas de jogos da família */
    private function capasDaFamilia(string $familia, int $quantas = 3): array
    {
        return DB::table('jogos')
            ->whereNotNull('capa')
            ->whereExists(fn ($sub) => $sub->from('jogo_plataforma')
                ->join('plataformas', 'plataformas.id', 'jogo_plataforma.plataforma_id')
                ->whereColumn('jogo_plataforma.jogo_id', 'jogos.id')
                ->where('plataformas.familia', $familia))
            ->orderBy('id')
            ->limit($quantas)
            ->pluck('capa')
            ->all();
    }
}
