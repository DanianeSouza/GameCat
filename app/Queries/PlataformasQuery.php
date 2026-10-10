<?php

namespace App\Queries;

use App\Support\Pesquisa;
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
     * Dados da página /plataformas. Com uma pesquisa (2+ letras) junta as
     * plataformas encontradas e deixa só as famílias que correspondem, pelo
     * nome ou por terem uma dessas plataformas.
     *
     * @return array{familias: Collection<string, object>, porSeccao: Collection<string, Collection>, encontradas: Collection|null}
     */
    public function paraLista(string $pesquisa = ''): array
    {
        $familias = $this->familias();
        $encontradas = null;

        if (mb_strlen($pesquisa) >= JogosQuery::MIN_LETRAS_PESQUISA) {
            $encontradas = $this->procurar($pesquisa);
            $comResultado = $encontradas->pluck('familia')->unique();
            $familias = $familias->filter(fn ($familia) => $comResultado->contains($familia->familia)
                || str_contains(mb_strtolower($familia->nome), mb_strtolower($pesquisa)));
        }

        return ['familias' => $familias, 'porSeccao' => $familias->groupBy('seccao'), 'encontradas' => $encontradas];
    }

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

    /**
     * Plataformas cujo nome contém o texto (ex.: "ps" → PS5, PS4, PS Vita),
     * as que começam por ele primeiro, com a família e o número de jogos.
     *
     * @return Collection<int, object{nome: string, slug: string, familia: string, total: int}>
     */
    public function procurar(string $texto, int $limite = 24): Collection
    {
        $consulta = DB::table('plataformas')
            ->leftJoin('jogo_plataforma', 'jogo_plataforma.plataforma_id', 'plataformas.id')
            ->groupBy('plataformas.id', 'plataformas.nome', 'plataformas.slug', 'plataformas.familia')
            ->select('plataformas.nome', 'plataformas.slug', 'plataformas.familia', DB::raw('count(jogo_plataforma.jogo_id) as total'));
        // Também pelo slug, com a abreviatura que toda a gente usa: "ps5" → playstation5
        $slug = preg_replace('/^ps(?=\d|$|\s)/', 'playstation', str_replace(' ', '', mb_strtolower(trim($texto))));
        $consulta->where(function ($ou) use ($texto, $slug) {
            Pesquisa::contem($ou, 'plataformas.nome', $texto);
            $ou->orWhereRaw("plataformas.slug LIKE ? ESCAPE '!'", ['%' . Pesquisa::escapar($slug) . '%']);
        });

        return $consulta
            ->orderByRaw("case when plataformas.nome like ? escape '!' then 0 else 1 end", [Pesquisa::escapar($texto) . '%'])
            ->orderByDesc('total')
            ->limit($limite)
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
