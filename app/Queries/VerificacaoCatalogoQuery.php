<?php

namespace App\Queries;

use App\Services\Rawg\ImportadorRawg;
use App\Services\Rawg\ReparadorCatalogo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Procura dados suspeitos no catálogo sem falar com a RAWG nem mudar nada
 * (comando catalogo:verificar). Para comparar com a RAWG jogo a jogo, usa-se
 * catalogo:reparar sem --aplicar.
 */
class VerificacaoCatalogoQuery
{
    /** Secções do relatório, pela ordem em que aparecem. */
    public const SECCOES = [
        'imagens_repetidas' => 'A mesma imagem em jogos diferentes',
        'estudio_de_portes' => 'Jogos cujo estúdio só fez a versão de outra plataforma',
        'nomes_repetidos' => 'Jogos com o mesmo nome',
        'sem_plataformas' => 'Jogos sem plataformas',
        'sem_rawg' => 'Jogos sem ligação à RAWG (não dá para confirmar os dados)',
        'ficheiros_em_falta' => 'Imagens que não existem no disco',
        'estudios_vazios' => 'Estúdios sem jogos',
    ];

    /** @return array<string, list<string>> secção → linhas do relatório */
    public function problemas(): array
    {
        $jogos = DB::table('jogos')->join('estudios', 'estudios.id', 'jogos.estudio_id')
            ->orderBy('jogos.nome')
            ->get(['jogos.id', 'jogos.nome', 'jogos.rawg_id', 'jogos.capa', 'estudios.nome as estudio']);
        $rotulo = fn (object $jogo) => "{$jogo->nome} (#{$jogo->id})";

        [$repetidas, $emFalta] = $this->imagens($jogos->pluck('nome', 'id')->all());

        return [
            'imagens_repetidas' => $repetidas,
            'estudio_de_portes' => $jogos
                ->filter(fn ($jogo) => in_array(mb_strtolower(trim($jogo->estudio)), ImportadorRawg::ESTUDIOS_DE_PORTES, true))
                ->map(fn ($jogo) => $rotulo($jogo) . " — {$jogo->estudio}")->values()->all(),
            'nomes_repetidos' => $jogos->groupBy(fn ($jogo) => ReparadorCatalogo::normalizar($jogo->nome))
                ->filter(fn ($grupo) => $grupo->count() > 1)
                ->map(fn ($grupo) => $grupo->map($rotulo)->implode(', '))->values()->all(),
            'sem_plataformas' => $jogos->whereNotIn('id', DB::table('jogo_plataforma')->distinct()->pluck('jogo_id'))
                ->map($rotulo)->values()->all(),
            'sem_rawg' => $jogos->whereNull('rawg_id')->map($rotulo)->values()->all(),
            'ficheiros_em_falta' => $emFalta,
            'estudios_vazios' => DB::table('estudios')
                ->whereNotExists(fn ($sub) => $sub->from('jogos')->whereColumn('jogos.estudio_id', 'estudios.id'))
                ->orderBy('nome')->pluck('nome')->all(),
        ];
    }

    /**
     * Compara o conteúdo das capas e das imagens das galerias: o mesmo
     * ficheiro em jogos diferentes quase sempre quer dizer uma imagem que
     * não é do jogo.
     *
     * @param  array<int, string>  $nomes  id do jogo → nome
     * @return array{0: list<string>, 1: list<string>} [repetidas, em falta]
     */
    private function imagens(array $nomes): array
    {
        $imagens = DB::table('jogos')->whereNotNull('capa')->get(['id as jogo_id', 'capa as caminho'])
            ->concat(DB::table('imagens_jogo')->get(['jogo_id', 'caminho']));

        $porConteudo = [];
        $emFalta = [];
        foreach ($imagens as $imagem) {
            if (! Storage::exists($imagem->caminho)) {
                $emFalta[] = ($nomes[$imagem->jogo_id] ?? "Jogo #{$imagem->jogo_id}") . ": {$imagem->caminho}";

                continue;
            }
            $porConteudo[md5(Storage::get($imagem->caminho))][$imagem->jogo_id] = true;
        }

        $repetidas = collect($porConteudo)
            ->filter(fn ($jogos) => count($jogos) > 1)
            ->map(fn ($jogos) => collect(array_keys($jogos))->map(fn ($id) => $nomes[$id] ?? "#{$id}")->sort()->implode(', '))
            ->unique()->values()->all();

        return [$repetidas, $emFalta];
    }
}
