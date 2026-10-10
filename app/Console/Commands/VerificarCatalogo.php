<?php

namespace App\Console\Commands;

use App\Queries\VerificacaoCatalogoQuery;
use Illuminate\Console\Command;

/**
 * Relatório de dados suspeitos no catálogo (não muda nada nem precisa da RAWG):
 * imagens repetidas entre jogos, estúdios de portes, nomes repetidos, jogos
 * sem plataformas ou sem ligação à RAWG, imagens em falta e estúdios vazios.
 *
 *   php artisan catalogo:verificar
 *
 * Para comparar cada jogo com a ficha da RAWG: php artisan catalogo:reparar
 */
class VerificarCatalogo extends Command
{
    protected $signature = 'catalogo:verificar';

    protected $description = 'Procura dados suspeitos no catálogo (imagens repetidas, estúdios errados, jogos repetidos...)';

    public function handle(VerificacaoCatalogoQuery $verificacao): int
    {
        $problemas = $verificacao->problemas();
        $total = 0;

        foreach (VerificacaoCatalogoQuery::SECCOES as $chave => $titulo) {
            $linhas = $problemas[$chave] ?? [];
            $total += count($linhas);
            $this->line('');
            count($linhas) ? $this->warn("{$titulo}: " . count($linhas)) : $this->info("{$titulo}: 0");
            foreach (array_slice($linhas, 0, 30) as $linha) {
                $this->line('  • ' . $linha);
            }
            if (count($linhas) > 30) {
                $this->line('  … e mais ' . (count($linhas) - 30));
            }
        }

        $this->line('');
        $total
            ? $this->comment('Para comparar com a RAWG e ver o que seria corrigido: php artisan catalogo:reparar (sem --aplicar não muda nada).')
            : $this->info('Não foi encontrado nada suspeito.');

        return self::SUCCESS;
    }
}
