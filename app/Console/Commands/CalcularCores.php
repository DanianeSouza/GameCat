<?php

namespace App\Console\Commands;

use App\Services\ManutencaoService;
use Illuminate\Console\Command;

/**
 * Calcula a cor de destaque dos jogos que ainda não a têm (por exemplo,
 * os importados antes de esta funcionalidade existir).
 *
 *   php artisan jogos:cores           só os que faltam
 *   php artisan jogos:cores --todos   recalcula todos
 */
class CalcularCores extends Command
{
    protected $signature = 'jogos:cores {--todos : Recalcula também os que já têm cor}';

    protected $description = 'Calcula a cor de destaque de cada jogo a partir da capa';

    public function handle(ManutencaoService $manutencao): int
    {
        if (! extension_loaded('gd')) {
            $this->error('A extensão GD do PHP não está ativa (ver php.ini: extension=gd).');

            return self::FAILURE;
        }

        $jogos = $manutencao->jogosSemCor((bool) $this->option('todos'));

        $calculadas = 0;
        $this->withProgressBar($jogos, function ($jogo) use ($manutencao, &$calculadas) {
            $calculadas += (int) $manutencao->calcularCor($jogo);
        });

        $this->newLine(2);
        $this->info("Cor calculada para {$calculadas} de {$jogos->count()} jogos.");

        return self::SUCCESS;
    }
}
