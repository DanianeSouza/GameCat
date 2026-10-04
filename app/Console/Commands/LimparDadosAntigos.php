<?php

namespace App\Console\Commands;

use App\Queries\RankingQuery;
use App\Services\RankingService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Limpeza periódica das tabelas que crescem sozinhas (corre todos os dias
 * pelo agendador, ver routes/console.php):
 *  - pedidos de nova password já expirados;
 *  - pontuações da zona de descanso além das 10 melhores de cada pessoa
 *    em cada jogo (o ranking só usa a melhor).
 */
class LimparDadosAntigos extends Command
{
    protected $signature = 'dados:limpar';

    protected $description = 'Apaga pedidos de password expirados e pontuações antigas que já não contam';

    public function handle(RankingService $ranking): int
    {
        $pedidos = DB::table('pedidos_password')->where('expira_em', '<', now())->delete();

        $pontuacoes = 0;
        DB::table('pontuacoes')->select('user_id', 'jogo')->groupBy('user_id', 'jogo')
            ->havingRaw('count(*) > ?', [RankingQuery::MAX_POR_PESSOA])
            ->get()
            ->each(function ($grupo) use ($ranking, &$pontuacoes) {
                $pontuacoes += $ranking->podar((int) $grupo->user_id, $grupo->jogo);
            });

        $this->info("Pedidos de password expirados: {$pedidos} · Pontuações antigas: {$pontuacoes}");

        return self::SUCCESS;
    }
}
