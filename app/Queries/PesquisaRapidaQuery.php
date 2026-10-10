<?php

namespace App\Queries;

use App\Services\PesquisasRecentesService;
use App\Support\Imagens;
use App\Support\Pesquisa;
use App\Support\Plataformas;
use App\Support\Texto;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Pesquisa rápida (Ctrl+K), sugestões das caixas de pesquisa e histórico
 * de pesquisas. Devolve os dados já no formato que o JavaScript mostra:
 * só texto e URLs, nunca HTML (o JS insere com textContent).
 */
class PesquisaRapidaQuery
{
    public const MIN_LETRAS = 2;

    public const MAX_JOGOS = 6;

    public const MAX_ESTUDIOS = 3;

    public function __construct(private PlataformasQuery $plataformas)
    {
    }

    /**
     * Últimas pesquisas da pessoa, a mais recente primeiro.
     *
     * @return array<int, string>
     */
    public function recentes(int $userId, int $quantas = PesquisasRecentesService::MAXIMO): array
    {
        return DB::table('pesquisas_recentes')->where('user_id', $userId)
            ->orderByDesc('id')->limit($quantas)->pluck('termo')->all();
    }

    /**
     * Pesquisa rápida (Ctrl+K): jogos e estúdios. Sem texto suficiente,
     * sugere alguns jogos com capa.
     *
     * @return array{jogos: list<array<string, mixed>>, estudios: list<array<string, mixed>>, sugestoes: bool}
     */
    public function procurar(string $texto): array
    {
        $texto = trim($texto);

        if (mb_strlen($texto) < self::MIN_LETRAS) {
            $jogos = $this->consultaJogos()->whereNotNull('jogos.capa')->orderBy('jogos.id')->limit(self::MAX_JOGOS)->get();

            return ['jogos' => $jogos->map($this->formatarJogo(...))->all(), 'estudios' => [], 'sugestoes' => true];
        }

        return [
            'jogos' => $this->jogos($texto)->map($this->formatarJogo(...))->all(),
            'estudios' => $this->estudios($texto, self::MAX_ESTUDIOS)->map(fn ($estudio) => $this->formatarEstudio($estudio, comLogo: false))->all(),
            'sugestoes' => false,
        ];
    }

    /**
     * Sugestões enquanto se escreve nas caixas de pesquisa das listas
     * (catálogo, estúdios, editoras, plataformas): a partir de MIN_LETRAS,
     * até 6 nomes.
     *
     * @return list<array<string, mixed>>
     */
    public function sugerir(string $tipo, string $texto, ?string $familia = null): array
    {
        $texto = trim($texto);
        if (mb_strlen($texto) < self::MIN_LETRAS) {
            return [];
        }

        return match ($tipo) {
            'estudios' => $this->estudios($texto, self::MAX_JOGOS)->map($this->formatarEstudio(...))->all(),
            'editoras' => $this->editoras($texto)->map(fn ($editora) => [
                'nome' => $editora->nome,
                'detalhe' => Texto::contar($editora->jogos_count, 'jogo'),
                'url' => route('editoras.show', $editora->id),
                'capa' => null,
            ])->all(),
            'plataformas' => $this->plataformas->procurar($texto, self::MAX_JOGOS)->map(fn ($plataforma) => [
                'nome' => $plataforma->nome,
                'detalhe' => Plataformas::nome($plataforma->familia) . ' · ' . Texto::contar($plataforma->total, 'jogo'),
                'url' => route('plataformas.show', [$plataforma->familia, 'plataforma' => $plataforma->slug]),
                'capa' => null,
            ])->all(),
            default => $this->jogos($texto, $familia)->map($this->formatarJogo(...))->all(),
        };
    }

    // ---------- Consultas (os nomes que começam pelo texto vêm primeiro) ----------

    /** @param  string|null  $familia  só jogos desta família (ex.: na página da PlayStation) */
    private function jogos(string $texto, ?string $familia = null): Collection
    {
        $consulta = $this->consultaJogos();
        Pesquisa::contem($consulta, 'jogos.nome', $texto);

        if ($familia) {
            $consulta->whereExists(fn ($sub) => $sub->from('jogo_plataforma')
                ->join('plataformas', 'plataformas.id', 'jogo_plataforma.plataforma_id')
                ->whereColumn('jogo_plataforma.jogo_id', 'jogos.id')
                ->where('plataformas.familia', $familia));
        }

        return $this->primeiroOsQueComecam($consulta, 'jogos.nome', $texto)->limit(self::MAX_JOGOS)->get();
    }

    private function estudios(string $texto, int $limite): Collection
    {
        $consulta = DB::table('estudios')->select('estudios.id', 'estudios.nome', 'estudios.logo')
            ->selectSub(fn ($sub) => $sub->from('jogos')->selectRaw('count(*)')->whereColumn('jogos.estudio_id', 'estudios.id'), 'jogos_count');
        Pesquisa::contem($consulta, 'estudios.nome', $texto);

        return $this->primeiroOsQueComecam($consulta, 'estudios.nome', $texto)->limit($limite)->get();
    }

    private function editoras(string $texto): Collection
    {
        $consulta = DB::table('editoras')->leftJoin('jogo_editora', 'jogo_editora.editora_id', 'editoras.id')
            ->groupBy('editoras.id', 'editoras.nome')
            ->select('editoras.id', 'editoras.nome', DB::raw('count(jogo_editora.jogo_id) as jogos_count'));
        Pesquisa::contem($consulta, 'editoras.nome', $texto);

        return $this->primeiroOsQueComecam($consulta, 'editoras.nome', $texto)->limit(self::MAX_JOGOS)->get();
    }

    private function consultaJogos(): Builder
    {
        return DB::table('jogos')
            ->join('estudios', 'jogos.estudio_id', 'estudios.id')
            ->select('jogos.id', 'jogos.nome', 'jogos.capa', 'jogos.data_lancamento', 'estudios.nome as estudio_nome');
    }

    /** "halo" mostra "Halo Infinite" antes de "Shadow of Halo"; depois, por ordem alfabética. */
    private function primeiroOsQueComecam(Builder $consulta, string $coluna, string $texto): Builder
    {
        return $consulta->orderByRaw("case when {$coluna} like ? escape '!' then 0 else 1 end", [Pesquisa::escapar($texto) . '%'])
            ->orderBy($coluna);
    }

    // ---------- Formato enviado ao JavaScript ----------

    /** @return array<string, mixed> */
    private function formatarJogo(object $jogo): array
    {
        return [
            'id' => $jogo->id,
            'nome' => $jogo->nome,
            'detalhe' => $jogo->estudio_nome . ' · ' . Carbon::parse($jogo->data_lancamento)->year,
            'capa' => $jogo->capa ? Imagens::urlMiniatura($jogo->capa) : null,
            'url' => route('jogos.show', $jogo->id),
        ];
    }

    /** @return array<string, mixed> */
    private function formatarEstudio(object $estudio, bool $comLogo = true): array
    {
        return [
            'id' => $estudio->id,
            'nome' => $estudio->nome,
            'detalhe' => Texto::contar($estudio->jogos_count, 'jogo'),
            'url' => route('jogos.porEstudio', $estudio->id),
        ] + ($comLogo ? ['capa' => $estudio->logo ? Imagens::urlMiniatura($estudio->logo) : null] : []);
    }
}
