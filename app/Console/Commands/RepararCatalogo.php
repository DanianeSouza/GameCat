<?php

namespace App\Console\Commands;

use App\Services\Rawg\ReparadorCatalogo;
use Illuminate\Console\Command;

/**
 * Arruma o catálogo: junta jogos repetidos (catálogo antigo + RAWG), liga à
 * RAWG os jogos sem rawg_id, corrige estúdio/plataformas/editoras de cada
 * jogo e junta estúdios repetidos. Ver App\Services\Rawg\ReparadorCatalogo.
 *
 *   php artisan catalogo:reparar               compara com a RAWG e mostra o que vai mudar (nada é alterado)
 *   php artisan catalogo:reparar --aplicar     aplica as correções
 *   php artisan catalogo:reparar --aplicar --imagens   e volta a descarregar capas e galerias
 *   php artisan catalogo:reparar --sem-procurar        não procura na RAWG os jogos sem rawg_id
 *
 * Precisa de RAWG_API_KEY no .env (exceto para juntar os repetidos).
 */
class RepararCatalogo extends Command
{
    protected $signature = 'catalogo:reparar
        {--aplicar : Aplica as correções (sem isto só mostra o relatório)}
        {--imagens : Volta a descarregar a capa e a galeria de cada jogo da RAWG}
        {--sem-procurar : Não procura na RAWG os jogos que não têm rawg_id}';

    protected $description = 'Corrige plataformas, estúdios, jogos repetidos e imagens do catálogo com os dados da RAWG';

    public function handle(ReparadorCatalogo $reparador): int
    {
        $aplicar = (bool) $this->option('aplicar');
        $procurar = ! $this->option('sem-procurar') && filled(config('services.rawg.key'));

        if (! $procurar && ! $this->option('sem-procurar')) {
            $this->warn('Sem RAWG_API_KEY no .env: só se juntam os jogos e estúdios repetidos.');
        }
        if ($aplicar && ! $this->confirm('Vai alterar o catálogo (os jogos repetidos são apagados depois de passar as reviews e favoritos). Continuar?', true)) {
            return self::SUCCESS;
        }

        $relatorio = $reparador->reparar($aplicar, $procurar, (bool) $this->option('imagens'), function (string $texto) {
            $this->output->write("\r\033[K" . mb_strimwidth($texto, 0, 70, '…'));
        });
        $this->output->write("\r\033[K");

        $titulos = [
            'juntados' => 'Jogos repetidos juntados ao da RAWG',
            'ligados' => 'Jogos ligados à RAWG pelo nome',
            'sem_correspondencia' => 'Sem correspondência na RAWG (ficam como estão)',
            'corrigidos' => $aplicar ? 'Jogos corrigidos' : 'Jogos diferentes da RAWG (a corrigir)',
            'estudios_juntados' => 'Estúdios repetidos juntados',
            'estudios_apagados' => 'Estúdios que ficaram vazios (apagados)',
            'erros' => 'Erros',
        ];
        foreach ($titulos as $chave => $titulo) {
            $linhas = $relatorio[$chave] ?? [];
            $this->line('');
            $this->info($titulo . ': ' . count($linhas));
            foreach (array_slice($linhas, 0, 40) as $linha) {
                $this->line('  • ' . $linha);
            }
            if (count($linhas) > 40) {
                $this->line('  … e mais ' . (count($linhas) - 40));
            }
        }

        $this->line('');
        $aplicar
            ? $this->info('Catálogo arrumado.')
            : $this->comment('Nada foi alterado. Corre com --aplicar para fazer as correções.');

        return self::SUCCESS;
    }
}
