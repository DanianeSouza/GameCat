<?php

namespace App\Queries;

use App\Support\Imagens;
use App\Support\Pesquisa;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Resultados da pesquisa rápida (Ctrl+K), já no formato que o JavaScript
 * mostra: só texto e URLs, nunca HTML (o JS insere com textContent).
 *
 * Os jogos que começam pelo texto aparecem antes dos que só o contêm
 * ("halo" mostra "Halo Infinite" antes de "Shadow of Halo").
 */
class PesquisaRapidaQuery
{
    public const MIN_LETRAS = 2;

    public const MAX_JOGOS = 6;

    public const MAX_ESTUDIOS = 3;

    /**
     * @return array{jogos: list<array<string, mixed>>, estudios: list<array<string, mixed>>, sugestoes: bool}
     */
    public function procurar(string $texto): array
    {
        $texto = trim($texto);

        // Sem texto suficiente: sugere os jogos em destaque
        if (mb_strlen($texto) < self::MIN_LETRAS) {
            $jogos = $this->consultaJogos()->whereNotNull('jogos.capa')->orderBy('jogos.id')->limit(self::MAX_JOGOS)->get();

            return ['jogos' => $jogos->map($this->formatarJogo(...))->all(), 'estudios' => [], 'sugestoes' => true];
        }

        $consulta = $this->consultaJogos();
        Pesquisa::contem($consulta, 'jogos.nome', $texto);
        $jogos = $consulta
            ->orderByRaw("case when jogos.nome like ? escape '!' then 0 else 1 end", [Pesquisa::escapar($texto) . '%'])
            ->orderBy('jogos.nome')
            ->limit(self::MAX_JOGOS)
            ->get();

        $consultaEstudios = DB::table('estudios')
            ->select('estudios.id', 'estudios.nome')
            ->selectSub(fn ($sub) => $sub->from('jogos')->selectRaw('count(*)')->whereColumn('jogos.estudio_id', 'estudios.id'), 'jogos_count');
        Pesquisa::contem($consultaEstudios, 'estudios.nome', $texto);
        $estudios = $consultaEstudios->orderBy('estudios.nome')->limit(self::MAX_ESTUDIOS)->get();

        return [
            'jogos' => $jogos->map($this->formatarJogo(...))->all(),
            'estudios' => $estudios->map(fn ($estudio) => [
                'id' => $estudio->id,
                'nome' => $estudio->nome,
                'detalhe' => $estudio->jogos_count . ' ' . ($estudio->jogos_count == 1 ? 'jogo' : 'jogos'),
                'url' => route('jogos.porEstudio', $estudio->id),
            ])->all(),
            'sugestoes' => false,
        ];
    }

    private function consultaJogos(): Builder
    {
        return DB::table('jogos')
            ->join('estudios', 'jogos.estudio_id', 'estudios.id')
            ->select('jogos.id', 'jogos.nome', 'jogos.capa', 'jogos.data_lancamento', 'estudios.nome as estudio_nome');
    }

    /** @return array<string, mixed> */
    private function formatarJogo(object $jogo): array
    {
        return [
            'id' => $jogo->id,
            'nome' => $jogo->nome,
            'detalhe' => $jogo->estudio_nome . ' · ' . Carbon::parse($jogo->data_lancamento)->year,
            'capa' => Imagens::urlMiniatura($jogo->capa),
            'url' => route('jogos.show', $jogo->id),
        ];
    }

    /**
     * Sugestões enquanto se escreve nas caixas de pesquisa das listas
     * (catálogo, estúdios, editoras, plataformas): a partir de MIN_LETRAS, até 6 nomes,
     * os que começam pelo texto primeiro.
     *
     * @return list<array{nome: string, detalhe: string, url: string, capa: ?string}>
     */
    public function sugerir(string $tipo, string $texto, ?string $familia = null): array
    {
        $texto = trim($texto);
        if (mb_strlen($texto) < self::MIN_LETRAS) {
            return [];
        }
        $primeiroOsQueComecam = fn ($coluna) => ["case when {$coluna} like ? escape '!' then 0 else 1 end", [Pesquisa::escapar($texto) . '%']];

        if ($tipo === 'estudios') {
            $consulta = DB::table('estudios')->select('estudios.id', 'estudios.nome', 'estudios.logo')
                ->selectSub(fn ($sub) => $sub->from('jogos')->selectRaw('count(*)')->whereColumn('jogos.estudio_id', 'estudios.id'), 'jogos_count');
            Pesquisa::contem($consulta, 'estudios.nome', $texto);

            return $consulta->orderByRaw(...$primeiroOsQueComecam('estudios.nome'))->orderBy('estudios.nome')->limit(self::MAX_JOGOS)->get()
                ->map(fn ($estudio) => [
                    'nome' => $estudio->nome,
                    'detalhe' => $estudio->jogos_count . ' ' . ($estudio->jogos_count == 1 ? 'jogo' : 'jogos'),
                    'url' => route('jogos.porEstudio', $estudio->id),
                    'capa' => $estudio->logo ? Imagens::urlMiniatura($estudio->logo) : null,
                ])->all();
        }

        if ($tipo === 'editoras') {
            $consulta = DB::table('editoras')->leftJoin('jogo_editora', 'jogo_editora.editora_id', 'editoras.id')
                ->groupBy('editoras.id', 'editoras.nome')
                ->select('editoras.id', 'editoras.nome', DB::raw('count(jogo_editora.jogo_id) as jogos_count'));
            Pesquisa::contem($consulta, 'editoras.nome', $texto);

            return $consulta->orderByRaw(...$primeiroOsQueComecam('editoras.nome'))->orderBy('editoras.nome')->limit(self::MAX_JOGOS)->get()
                ->map(fn ($editora) => [
                    'nome' => $editora->nome,
                    'detalhe' => $editora->jogos_count . ' ' . ($editora->jogos_count == 1 ? 'jogo' : 'jogos'),
                    'url' => route('editoras.show', $editora->id),
                    'capa' => null,
                ])->all();
        }

        if ($tipo === 'plataformas') {
            return app(PlataformasQuery::class)->procurar($texto, self::MAX_JOGOS)
                ->map(fn ($plataforma) => [
                    'nome' => $plataforma->nome,
                    'detalhe' => \App\Support\Plataformas::nome($plataforma->familia) . ' · ' . $plataforma->total . ' ' . ($plataforma->total == 1 ? 'jogo' : 'jogos'),
                    'url' => route('plataformas.show', [$plataforma->familia, 'plataforma' => $plataforma->slug]),
                    'capa' => null,
                ])->all();
        }

        $consulta = $this->consultaJogos();
        Pesquisa::contem($consulta, 'jogos.nome', $texto);
        // Na página de uma família (ex.: PlayStation), só os jogos dessa família
        if ($familia) {
            $consulta->whereExists(fn ($sub) => $sub->from('jogo_plataforma')
                ->join('plataformas', 'plataformas.id', 'jogo_plataforma.plataforma_id')
                ->whereColumn('jogo_plataforma.jogo_id', 'jogos.id')
                ->where('plataformas.familia', $familia));
        }

        return $consulta->orderByRaw(...$primeiroOsQueComecam('jogos.nome'))->orderBy('jogos.nome')->limit(self::MAX_JOGOS)->get()
            ->map(fn ($jogo) => [
                'nome' => $jogo->nome,
                'detalhe' => $jogo->estudio_nome . ' · ' . Carbon::parse($jogo->data_lancamento)->year,
                'url' => route('jogos.show', $jogo->id),
                'capa' => $jogo->capa ? Imagens::urlMiniatura($jogo->capa) : null,
            ])->all();
    }
}
