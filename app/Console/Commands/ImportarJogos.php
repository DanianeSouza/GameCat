<?php

namespace App\Console\Commands;

use App\Services\Rawg\ImportadorRawg;
use App\Support\CachesCatalogo;
use App\Support\Plataformas;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/**
 * Importa jogos reais da API RAWG, equilibrados por secção: os mais
 * populares de Android, iOS, PC, PlayStation, Xbox e Nintendo.
 *
 * Exemplos:
 *   php artisan jogos:importar                       20 por família (até ~120 jogos)
 *   php artisan jogos:importar --limpar              apaga o catálogo atual primeiro
 *   php artisan jogos:importar --por-seccao=40
 *   php artisan jogos:importar --seccoes=android,ios só estas famílias
 *
 * Precisa de RAWG_API_KEY no .env (chave gratuita em https://rawg.io/apidocs).
 */
class ImportarJogos extends Command
{
    protected $signature = 'jogos:importar
        {--por-seccao=20 : Quantos jogos importar de cada família de plataformas (os mais populares primeiro)}
        {--seccoes= : Só estas famílias, separadas por vírgulas (android, ios, pc, playstation, xbox, nintendo)}
        {--destaques=15 : Jogos a mais para as secções do início (melhores do ano, free to play, multiplayer, co-op, aclamados); 0 = não}
        {--limpar : Apaga TODOS os estúdios e jogos atuais (e as reviews, favoritos e galerias deles) antes de importar}';

    protected $description = 'Importa jogos reais (plataformas, estúdio, editoras, lojas, capa e screenshots) da API RAWG';

    public function handle(ImportadorRawg $importador): int
    {
        $porSeccao = max(1, (int) $this->option('por-seccao'));
        $familias = $this->familiasEscolhidas();
        if ($familias === false) {
            return self::FAILURE;
        }

        if ($this->option('limpar')) {
            $this->warn('Isto apaga todos os estúdios e jogos atuais, com as reviews, favoritos e galerias.');

            if (! $this->confirm('Continuar?', false)) {
                $this->info('Nada foi alterado.');

                return self::SUCCESS;
            }

            $apagados = $importador->apagarCatalogoAtual();
            $this->info("{$apagados} estúdio(s) apagado(s).");
        }

        try {
            $this->info('A procurar os jogos mais populares de cada secção...');
            $lista = $importador->listar($porSeccao, $familias);
            if (($destaques = (int) $this->option('destaques')) > 0) {
                $this->info('A juntar os destaques (melhores do ano, free to play, multiplayer, co-op, aclamados)...');
                $lista = $importador->juntarDestaques($lista, $destaques);
            }

            $this->info('A importar ' . count($lista) . ' jogos (pode demorar alguns minutos por causa das imagens)...');
            $barra = $this->output->createProgressBar(count($lista));
            $barra->setFormat(' %current%/%max% [%bar%] %message%');
            $barra->setMessage('');
            $barra->start();

            $resumo = $importador->importar($lista, function (string $nome) use ($barra) {
                $barra->setMessage($nome);
                $barra->advance();
            });
        } catch (\Throwable $erro) {
            // Sem rede, erro 5xx da RAWG, chave errada...: o que já foi
            // importado fica; as caches são limpas na mesma. A chave nunca
            // aparece na mensagem (o URL do pedido leva-a como parâmetro).
            isset($barra) && $barra->clear();
            $this->limparCaches();
            $chave = (string) config('services.rawg.key');
            $mensagem = $chave !== '' ? str_replace($chave, '***', $erro->getMessage()) : $erro->getMessage();
            $this->error('A importação parou: ' . $mensagem);

            return self::FAILURE;
        }

        $barra->finish();
        $this->newLine(2);

        $this->limparCaches();

        $this->table(['Jogos novos', 'Estúdios novos', 'Editoras novas', 'Imagens', 'Trailers', 'Ignorados (sem data)'], [[
            $resumo['jogos'], $resumo['estudios'], $resumo['editoras'], $resumo['imagens'], $resumo['videos'] ?? 0, $resumo['ignorados'],
        ]]);
        $this->info('Importação concluída. Dados: RAWG (rawg.io).');

        return self::SUCCESS;
    }

    /** @return array<int, string>|null|false null = todas; false = opção inválida */
    private function familiasEscolhidas(): array|null|false
    {
        $texto = trim((string) $this->option('seccoes'));
        if ($texto === '') {
            return null;
        }

        $familias = array_map('trim', explode(',', strtolower($texto)));
        $invalidas = array_filter($familias, fn ($f) => ! Plataformas::existe($f) || $f === 'outra');
        if ($invalidas) {
            $this->error('Secção desconhecida: ' . implode(', ', $invalidas) . '. Usa: android, ios, pc, playstation, xbox, nintendo.');

            return false;
        }

        return $familias;
    }

    /** As listas em cache (menus de estúdios, estatísticas, início) ficaram desatualizadas. */
    private function limparCaches(): void
    {
        CachesCatalogo::limpar();
    }
}
