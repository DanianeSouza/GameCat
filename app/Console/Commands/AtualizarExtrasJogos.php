<?php

namespace App\Console\Commands;

use App\Services\Rawg\ImportadorRawg;
use Illuminate\Console\Command;
use App\Support\Premios;
use App\Support\CachesCatalogo;
use Illuminate\Support\Facades\DB;

/**
 * Completa os jogos já importados com dados da RAWG, sem voltar a
 * descarregar imagens: links das lojas, trailers, notas (crítica e
 * público), popularidade, tamanho e etiquetas (multiplayer, co-op, free to
 * play) usadas nas secções da página inicial. Marca também os prémios.
 *
 *   php artisan jogos:extras            (só os que ainda não têm trailers nem links)
 *   php artisan jogos:extras --todos    (todos os jogos da RAWG)
 *
 * Faz 3 pedidos à RAWG por jogo.
 */
class AtualizarExtrasJogos extends Command
{
    protected $signature = 'jogos:extras {--todos : Atualiza também os jogos que já têm links ou trailers}';

    protected $description = 'Completa os jogos já importados (lojas, trailers, notas, etiquetas e prémios) para as secções do início';

    public function handle(ImportadorRawg $importador): int
    {
        $consulta = DB::table('jogos')->whereNotNull('rawg_id')->select('id', 'rawg_id', 'nome');

        if (! $this->option('todos')) {
            $consulta->where(fn ($q) => $q->whereNull('popularidade')->orWhere(fn ($q) => $q
                ->whereNotExists(fn ($q) => $q->from('jogo_videos')->whereColumn('jogo_videos.jogo_id', 'jogos.id'))
                ->whereNotExists(fn ($q) => $q->from('jogo_loja')->whereColumn('jogo_loja.jogo_id', 'jogos.id')->whereNotNull('jogo_loja.url'))));
        }

        $jogos = $consulta->orderBy('id')->get();
        if ($jogos->isEmpty()) {
            Premios::aplicar();
            $this->info('Todos os jogos já estão completos. Usa --todos para atualizar mesmo assim.');

            return self::SUCCESS;
        }

        $this->info("A atualizar {$jogos->count()} jogos...");
        $barra = $this->output->createProgressBar($jogos->count());
        $total = ['lojas' => 0, 'videos' => 0];

        foreach ($jogos as $jogo) {
            $contagem = $importador->atualizarExtras($jogo->id, (int) $jogo->rawg_id);
            $importador->atualizarDestaque($jogo->id, (int) $jogo->rawg_id);
            $total['lojas'] += $contagem['lojas'];
            $total['videos'] += $contagem['videos'];
            $barra->advance();
        }

        $barra->finish();
        $this->newLine(2);
        $premios = Premios::aplicar();
        CachesCatalogo::limpar();
        $this->table(['Links de lojas', 'Trailers', 'Prémios marcados'], [[$total['lojas'], $total['videos'], $premios]]);
        $this->info('Concluído. Dados: RAWG (rawg.io).');

        return self::SUCCESS;
    }
}
