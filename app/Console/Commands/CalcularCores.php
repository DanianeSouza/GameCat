<?php

namespace App\Console\Commands;

use App\Support\Imagens;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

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

    public function handle(): int
    {
        if (! extension_loaded('gd')) {
            $this->error('A extensão GD do PHP não está ativa (ver php.ini: extension=gd).');

            return self::FAILURE;
        }

        $jogos = DB::table('jogos')
            ->whereNotNull('capa')
            ->when(! $this->option('todos'), fn ($consulta) => $consulta->whereNull('cor'))
            ->get(['id', 'capa']);

        $calculadas = 0;
        $this->withProgressBar($jogos, function ($jogo) use (&$calculadas) {
            $cor = Imagens::corDominante($jogo->capa);
            if ($cor) {
                DB::table('jogos')->where('id', $jogo->id)->update(['cor' => $cor]);
                $calculadas++;
            }
        });

        $this->newLine(2);
        $this->info("Cor calculada para {$calculadas} de {$jogos->count()} jogos.");

        return self::SUCCESS;
    }
}
