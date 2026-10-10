<?php

namespace App\Console\Commands;

use App\Services\ManutencaoService;
use Illuminate\Console\Command;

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

    public function handle(ManutencaoService $manutencao): int
    {
        ['pedidos' => $pedidos, 'pontuacoes' => $pontuacoes] = $manutencao->limparDadosAntigos();

        $this->info("Pedidos de password expirados: {$pedidos} · Pontuações antigas: {$pontuacoes}");

        return self::SUCCESS;
    }
}
