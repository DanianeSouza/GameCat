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
}
