<?php

namespace App\Console\Commands;

use App\Support\Imagens;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Apaga imagens "órfãs": ficheiros nas pastas de imagens que nenhum jogo,
 * estúdio ou utilizador usa (por exemplo, restos de importações antigas).
 *
 *   php artisan imagens:limpar-orfas            mostra o que encontrou e pede confirmação
 *   php artisan imagens:limpar-orfas --listar   só mostra, não apaga nada
 *
 * Uma imagem conta como "em uso" se estiver em jogos.capa,
 * imagens_jogo.caminho, estudios.logo ou users.avatar. As miniaturas
 * (pasta mini/) contam como em uso se o original estiver.
 */
class LimparImagensOrfas extends Command
{
    protected $signature = 'imagens:limpar-orfas
        {--listar : Só mostra as imagens órfãs, sem apagar}';

    protected $description = 'Apaga imagens guardadas que já não pertencem a nenhum jogo, estúdio ou utilizador';

    /** Pastas onde o site guarda imagens. */
    private const PASTAS = ['jogos', 'estudios', 'avatars'];

    public function handle(): int
    {
        $emUso = $this->imagensEmUso();

        $orfas = collect(self::PASTAS)
            ->flatMap(fn ($pasta) => Storage::allFiles($pasta))
            ->reject(fn ($ficheiro) => isset($emUso[$ficheiro]))
            ->values();

        if ($orfas->isEmpty()) {
            $this->info('Não há imagens órfãs. Está tudo arrumado.');

            return self::SUCCESS;
        }

        $tamanho = $orfas->sum(fn ($ficheiro) => Storage::size($ficheiro));
        $this->warn(sprintf('%d imagens órfãs (%.1f MB) que nenhum jogo, estúdio ou utilizador usa.', $orfas->count(), $tamanho / 1048576));
        $this->table(['Exemplos'], $orfas->take(8)->map(fn ($f) => [$f])->all());

        if ($this->option('listar')) {
            return self::SUCCESS;
        }

        if (! $this->confirm('Apagar estas imagens? Não dá para desfazer.', false)) {
            $this->info('Nada foi apagado.');

            return self::SUCCESS;
        }

        // Apagar aos poucos, para não passar uma lista gigante de uma vez
        $orfas->chunk(200)->each(fn ($bloco) => Storage::delete($bloco->all()));
        $this->info(sprintf('%d imagens apagadas: %.1f MB libertados.', $orfas->count(), $tamanho / 1048576));

        return self::SUCCESS;
    }

    /** @return array<string, true> caminho → true (pesquisa rápida com isset) */
    private function imagensEmUso(): array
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
