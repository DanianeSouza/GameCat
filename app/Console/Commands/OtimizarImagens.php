<?php

namespace App\Console\Commands;

use App\Support\Imagens;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Reduz as imagens já guardadas (capas, galerias, logótipos, avatares)
 * para no máximo 1600 px de largura. Útil depois de uma importação feita
 * antes de a otimização existir. Pode ser corrido mais do que uma vez.
 *
 *   php artisan imagens:otimizar
 */
class OtimizarImagens extends Command
{
    protected $signature = 'imagens:otimizar';

    protected $description = 'Reduz o tamanho das imagens guardadas (máx. 1600 px, JPEG) e cria as miniaturas dos cartões';

    public function handle(): int
    {
        // Sem a extensão GD não há como mexer nas imagens: avisa em vez de "não fazer nada" em silêncio
        if (! extension_loaded('gd')) {
            $this->error('A extensão GD do PHP não está ativa.');
            $this->line('Abre o php.ini (php --ini mostra onde está), tira o ";" da linha ";extension=gd" e corre o comando de novo.');

            return self::FAILURE;
        }

        $ficheiros = collect(['jogos', 'estudios', 'avatars'])
            ->flatMap(fn ($pasta) => Storage::allFiles($pasta))
            ->filter(fn ($f) => preg_match('/\.(jpe?g|png|webp)$/i', $f) && ! str_contains($f, '/mini/'))
            ->values();

        $antes = $ficheiros->sum(fn ($f) => Storage::size($f));
        $alteradas = 0;
        $miniaturas = 0;

        $this->withProgressBar($ficheiros, function ($ficheiro) use (&$alteradas, &$miniaturas) {
            $alteradas += Imagens::otimizar($ficheiro) ? 1 : 0;
            // Miniaturas só para os jogos (capas e galerias), que aparecem em cartões
            if (str_starts_with($ficheiro, 'jogos/') && ! Storage::exists(Imagens::caminhoMiniatura($ficheiro))) {
                $miniaturas += Imagens::criarMiniatura($ficheiro) ? 1 : 0;
            }
        });

        $depois = $ficheiros->sum(fn ($f) => Storage::size($f));
        $this->newLine(2);
        $this->info(sprintf('%d de %d imagens otimizadas: de %.1f MB para %.1f MB.',
            $alteradas, $ficheiros->count(), $antes / 1048576, $depois / 1048576));
        $this->info("{$miniaturas} miniaturas novas para os cartões.");

        return self::SUCCESS;
    }
}
