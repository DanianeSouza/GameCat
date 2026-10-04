<?php

namespace App\Queries;

use App\Models\Jogo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Números da página pública /estatisticas.
 *
 * Só agregações (count/avg) feitas pela base de dados; nenhuma devolve
 * dados pessoais de utilizadores.
 */
class EstatisticasQuery
{
    /** @return array<string, mixed> chaves com os nomes usados na vista estatisticas */
    public function resumo(): array
    {
        $totalJogos = DB::table('jogos')->count();

        return [
            'totalJogos' => $totalJogos,
            'totalEstudios' => DB::table('estudios')->count(),
            'totalReviews' => DB::table('reviews')->count(),
            'mediaGeral' => DB::table('reviews')->avg('rating'),
            'porGenero' => $this->contagem('genero'),
            'porPlataforma' => $this->porFamilia(),
            'topEditoras' => $this->topEditoras(),
            'porPegi' => $this->porPegi(),
            'porAno' => $this->porAno(),
            'topEstudios' => $this->topEstudios(),
            'porEstrelas' => $this->porEstrelas(),
        ];
    }

    /**
     * Quantos jogos há por valor de $coluna (do maior para o menor).
     *
     * @return Collection<int, object{rotulo: string, total: int}>
     */
    private function contagem(string $coluna): Collection
    {
        return DB::table('jogos')
            ->whereNotNull($coluna)
            ->select("{$coluna} as rotulo", DB::raw('count(*) as total'))
            ->groupBy($coluna)
            ->orderByDesc('total')
            ->orderBy($coluna)
            ->get();
    }

    /**
     * Jogos por família de plataforma (um jogo multiplataforma conta em cada uma).
     *
     * @return Collection<int, object{rotulo: string, familia: string, total: int}>
     */
    private function porFamilia(): Collection
    {
        return app(PlataformasQuery::class)->familias()
            ->map(fn ($linha) => (object) ['rotulo' => $linha->nome, 'familia' => $linha->familia, 'total' => $linha->total])
            ->sortByDesc('total')
            ->values();
    }

    /** @return Collection<int, object{id: int, nome: string, total: int}> */
    private function topEditoras(int $limite = 8): Collection
    {
        return DB::table('editoras')
            ->join('jogo_editora', 'jogo_editora.editora_id', 'editoras.id')
            ->select('editoras.id', 'editoras.nome', DB::raw('count(jogo_editora.jogo_id) as total'))
            ->groupBy('editoras.id', 'editoras.nome')
            ->orderByDesc('total')
            ->orderBy('editoras.nome')
            ->limit($limite)
            ->get();
    }

    /** @return Collection<int, object{rotulo: string, total: int}> PEGI por ordem (3, 7, 12...) e "Sem PEGI" no fim */
    private function porPegi(): Collection
    {
        $contagens = DB::table('jogos')
            ->select('pegi as rotulo', DB::raw('count(*) as total'))
            ->groupBy('pegi')
            ->get()
            ->keyBy(fn ($linha) => (string) $linha->rotulo);

        return collect(Jogo::PEGIS)
            ->map(fn ($pegi) => (object) ['rotulo' => "PEGI {$pegi}", 'total' => (int) ($contagens[(string) $pegi]->total ?? 0)])
            ->push((object) ['rotulo' => 'Sem PEGI', 'total' => (int) ($contagens['']->total ?? 0)])
            ->filter(fn ($linha) => $linha->total > 0)
            ->values();
    }

    /**
     * Lançamentos por ano, sem buracos (anos sem jogos aparecem com 0).
     * substr(data, 1, 4) funciona em MySQL e em SQLite (testes).
     *
     * @return Collection<int, object{ano: int, total: int}>
     */
    private function porAno(): Collection
    {
        $anos = DB::table('jogos')
            ->select(DB::raw('substr(data_lancamento, 1, 4) as ano'), DB::raw('count(*) as total'))
            ->groupBy('ano')
            ->pluck('total', 'ano');

        if ($anos->isEmpty()) {
            return collect();
        }

        $primeiro = (int) $anos->keys()->min();
        $ultimo = (int) $anos->keys()->max();

        return collect(range($primeiro, $ultimo))
            ->map(fn ($ano) => (object) ['ano' => $ano, 'total' => (int) ($anos[(string) $ano] ?? 0)]);
    }

    /** @return Collection<int, object{id: int, nome: string, total: int}> */
    private function topEstudios(int $limite = 8): Collection
    {
        return DB::table('estudios')
            ->join('jogos', 'jogos.estudio_id', 'estudios.id')
            ->select('estudios.id', 'estudios.nome', DB::raw('count(jogos.id) as total'))
            ->groupBy('estudios.id', 'estudios.nome')
            ->orderByDesc('total')
            ->orderBy('estudios.nome')
            ->limit($limite)
            ->get();
    }

    /** @return Collection<int, object{estrelas: int, total: int}> de 5 a 1 estrelas */
    private function porEstrelas(): Collection
    {
        $contagens = DB::table('reviews')
            ->select('rating', DB::raw('count(*) as total'))
            ->groupBy('rating')
            ->pluck('total', 'rating');

        return collect([5, 4, 3, 2, 1])
            ->map(fn ($estrelas) => (object) ['estrelas' => $estrelas, 'total' => (int) ($contagens[$estrelas] ?? 0)]);
    }
}
