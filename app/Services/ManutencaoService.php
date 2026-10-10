<?php

namespace App\Services;

use App\Queries\RankingQuery;
use App\Support\Imagens;
use App\Support\Premios;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Tarefas de manutenção usadas pelos comandos artisan (dados:limpar,
 * jogos:cores, jogos:extras, imagens:limpar-orfas) e pela importação.
 * Os comandos só mostram o progresso; o trabalho é feito aqui.
 */
class ManutencaoService
{
    public function __construct(private RankingService $ranking)
    {
    }

    /**
     * Apaga pedidos de nova password já expirados e as pontuações que já
     * não contam (o ranking só usa as 10 melhores de cada pessoa por jogo).
     *
     * @return array{pedidos: int, pontuacoes: int}
     */
    public function limparDadosAntigos(): array
    {
        $pedidos = DB::table('pedidos_password')->where('expira_em', '<', now())->delete();

        $pontuacoes = 0;
        DB::table('pontuacoes')->select('user_id', 'jogo')->groupBy('user_id', 'jogo')
            ->havingRaw('count(*) > ?', [RankingQuery::MAX_POR_PESSOA])
            ->get()
            ->each(function ($grupo) use (&$pontuacoes) {
                $pontuacoes += $this->ranking->podar((int) $grupo->user_id, $grupo->jogo);
            });

        return ['pedidos' => $pedidos, 'pontuacoes' => $pontuacoes];
    }

    /**
     * Jogos com capa a que falta a cor de destaque (ou todos, com $todos).
     *
     * @return Collection<int, object> id, capa
     */
    public function jogosSemCor(bool $todos = false): Collection
    {
        return DB::table('jogos')
            ->whereNotNull('capa')
            ->when(! $todos, fn ($consulta) => $consulta->whereNull('cor'))
            ->get(['id', 'capa']);
    }

    /** Calcula e grava a cor de destaque a partir da capa. @return bool false se a capa não deu cor */
    public function calcularCor(object $jogo): bool
    {
        $cor = Imagens::corDominante($jogo->capa);
        if ($cor) {
            DB::table('jogos')->where('id', $jogo->id)->update(['cor' => $cor]);
        }

        return (bool) $cor;
    }

    /**
     * Jogos da RAWG a que faltam dados extra (popularidade, trailers ou
     * links de lojas), ou todos os da RAWG, com $todos.
     *
     * @return Collection<int, object> id, rawg_id, nome
     */
    public function jogosPorCompletar(bool $todos = false): Collection
    {
        return DB::table('jogos')->whereNotNull('rawg_id')->select('id', 'rawg_id', 'nome')
            ->when(! $todos, fn ($consulta) => $consulta->where(fn ($q) => $q->whereNull('popularidade')->orWhere(fn ($q) => $q
                ->whereNotExists(fn ($q) => $q->from('jogo_videos')->whereColumn('jogo_videos.jogo_id', 'jogos.id'))
                ->whereNotExists(fn ($q) => $q->from('jogo_loja')->whereColumn('jogo_loja.jogo_id', 'jogos.id')->whereNotNull('jogo_loja.url')))))
            ->orderBy('id')
            ->get();
    }

    /**
     * Marca os prémios conhecidos (ver Support\Premios) nos jogos que ainda
     * não têm nenhum; os escritos pelo admin ficam como estão.
     *
     * @return int jogos marcados
     */
    public function marcarPremios(): int
    {
        $marcados = 0;
        DB::table('jogos')->whereNull('premios')->select('id', 'nome', 'data_lancamento')->orderBy('id')
            ->each(function ($jogo) use (&$marcados) {
                if ($premio = Premios::para($jogo->nome, $jogo->data_lancamento)) {
                    DB::table('jogos')->where('id', $jogo->id)->update(['premios' => $premio]);
                    $marcados++;
                }
            });

        return $marcados;
    }

    /**
     * Imagens referidas na base de dados (capas, galerias, logótipos e
     * fotos de perfil), com as respetivas miniaturas.
     *
     * @return array<string, true> caminho → true (para procurar com isset)
     */
    public function imagensEmUso(): array
    {
        $caminhos = collect()
            ->merge(DB::table('jogos')->whereNotNull('capa')->pluck('capa'))
            ->merge(DB::table('imagens_jogo')->pluck('caminho'))
            ->merge(DB::table('estudios')->whereNotNull('logo')->pluck('logo'))
            ->merge(DB::table('users')->whereNotNull('avatar')->pluck('avatar'));

        return $caminhos
            ->merge($caminhos->map(fn ($caminho) => Imagens::caminhoMiniatura($caminho)))
            ->mapWithKeys(fn ($caminho) => [$caminho => true])
            ->all();
    }
}
