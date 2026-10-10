<?php

namespace App\Services\Rawg;

use App\Services\JogoService;
use App\Support\Auditoria;
use App\Support\CachesCatalogo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Arruma os dados do catálogo que ficaram errados ao longo do projeto
 * (comando catalogo:reparar):
 *
 *  1. Jogos do catálogo antigo (Xbox CRM) ou criados à mão, sem rawg_id, que
 *     têm um gémeo importado da RAWG com o mesmo nome: o antigo é juntado ao
 *     da RAWG (reviews e favoritos passam para lá) e apagado. Era daqui que
 *     vinham jogos "em dois estúdios" e marcados só como Xbox.
 *  2. Jogos sem rawg_id e sem gémeo: procura-os na RAWG pelo nome; se houver
 *     um com o nome exatamente igual, liga-os (e o passo 3 corrige-os).
 *  3. Jogos da RAWG: volta a ler a ficha e corrige o estúdio (sem estúdios de
 *     portes, ver ImportadorRawg::ESTUDIOS_DE_PORTES), as plataformas e as
 *     editoras; com $imagens, também a capa e a galeria.
 *  4. Estúdios repetidos (mesmo nome) são juntados; os estúdios que ficaram
 *     sem jogos por causa desta arrumação (os do catálogo antigo) são apagados.
 *     Um estúdio vazio criado à mão por um admin fica.
 *
 * Sem $aplicar só faz o relatório (nada muda na base de dados): o passo 3
 * compara cada jogo com a ficha da RAWG e desfaz a comparação no fim.
 */
class ReparadorCatalogo
{
    /** @var array<string, array<int, string>> relatório por secção */
    private array $relatorio = [
        'juntados' => [],
        'ligados' => [],
        'sem_correspondencia' => [],
        'corrigidos' => [],
        'estudios_juntados' => [],
        'estudios_apagados' => [],
        'erros' => [],
    ];

    /** @var array<int, int> estúdios que perderam jogos nesta arrumação */
    private array $estudiosAfetados = [];

    public function __construct(
        private RawgCliente $rawg,
        private ImportadorRawg $importador,
        private JogoService $jogos,
    ) {
    }

    /**
     * @param  callable(string): void|null  $progresso
     * @return array<string, array<int, string>>
     */
    public function reparar(bool $aplicar, bool $procurarNaRawg = true, bool $imagens = false, ?callable $progresso = null): array
    {
        $this->juntarDuplicados($aplicar);
        if ($procurarNaRawg) {
            $this->ligarSemRawg($aplicar, $progresso);
        }
        $this->corrigirDaRawg($aplicar, $imagens, $progresso);
        $this->arrumarEstudios($aplicar);

        if ($aplicar) {
            CachesCatalogo::limpar();
            Auditoria::registar('catalogo.reparado', sprintf(
                '%d juntados, %d ligados à RAWG, %d corrigidos, %d estúdios juntados, %d estúdios vazios apagados',
                count($this->relatorio['juntados']), count($this->relatorio['ligados']), count($this->relatorio['corrigidos']),
                count($this->relatorio['estudios_juntados']), count($this->relatorio['estudios_apagados']),
            ));
        }

        return $this->relatorio;
    }

    /** "The Witcher® 3: Wild Hunt (2015)" → "thewitcher3wildhunt2015" (para comparar nomes). */
    public static function normalizar(string $nome): string
    {
        $nome = Str::lower(Str::ascii(str_replace(['®', '™', '©'], '', $nome)));

        return preg_replace('/[^a-z0-9]/', '', $nome);
    }

    // ---------- 1. Jogos antigos com gémeo da RAWG ----------

    private function juntarDuplicados(bool $aplicar): void
    {
        $daRawg = $this->porNome(DB::table('jogos')->whereNotNull('rawg_id')->get(['id', 'nome']));

        foreach (DB::table('jogos')->whereNull('rawg_id')->get(['id', 'nome']) as $antigo) {
            $gemeo = $daRawg[self::normalizar($antigo->nome)] ?? null;
            if (! $gemeo) {
                continue;
            }
            $this->relatorio['juntados'][] = "{$antigo->nome} (#{$antigo->id} → #{$gemeo->id})";
            if ($aplicar) {
                $this->juntarJogo($antigo->id, $gemeo->id);
            }
        }
    }

    /** Passa reviews e favoritos do jogo antigo para o novo e apaga o antigo. */
    private function juntarJogo(int $antigoId, int $novoId): void
    {
        $this->estudiosAfetados[] = (int) DB::table('jogos')->where('id', $antigoId)->value('estudio_id');
        DB::transaction(function () use ($antigoId, $novoId) {
            // Uma review por pessoa e jogo: se já tinha no novo, a do antigo sai
            $comReviewNoNovo = DB::table('reviews')->where('jogo_id', $novoId)->pluck('user_id');
            DB::table('reviews')->where('jogo_id', $antigoId)->whereIn('user_id', $comReviewNoNovo)->delete();
            DB::table('reviews')->where('jogo_id', $antigoId)->update(['jogo_id' => $novoId]);

            foreach (DB::table('favoritos')->where('jogo_id', $antigoId)->get() as $favorito) {
                DB::table('favoritos')->insertOrIgnore([
                    'user_id' => $favorito->user_id, 'jogo_id' => $novoId,
                    'created_at' => $favorito->created_at, 'updated_at' => now(),
                ]);
            }
        });

        $this->jogos->apagar($antigoId); // apaga também as imagens do antigo
    }

    // ---------- 2. Jogos sem rawg_id: procurar na RAWG ----------

    private function ligarSemRawg(bool $aplicar, ?callable $progresso): void
    {
        $existentes = DB::table('jogos')->whereNotNull('rawg_id')->pluck('id', 'rawg_id');

        foreach (DB::table('jogos')->whereNull('rawg_id')->orderBy('id')->get(['id', 'nome']) as $jogo) {
            $progresso && $progresso("A procurar {$jogo->nome}");
            try {
                $resultado = collect($this->rawg->procurar($jogo->nome))
                    ->first(fn ($r) => self::normalizar($r['name'] ?? '') === self::normalizar($jogo->nome));
            } catch (\Throwable $erro) {
                $this->relatorio['erros'][] = "{$jogo->nome}: " . RawgCliente::semChave($erro->getMessage());

                continue;
            }

            if (! $resultado) {
                $this->relatorio['sem_correspondencia'][] = "{$jogo->nome} (#{$jogo->id})";

                continue;
            }

            // Outro jogo já tem este rawg_id (nome ligeiramente diferente): junta
            if (isset($existentes[$resultado['id']])) {
                $this->relatorio['juntados'][] = "{$jogo->nome} (#{$jogo->id} → #{$existentes[$resultado['id']]})";
                if ($aplicar) {
                    $this->juntarJogo($jogo->id, $existentes[$resultado['id']]);
                }

                continue;
            }

            $this->relatorio['ligados'][] = "{$jogo->nome} → RAWG #{$resultado['id']}";
            if ($aplicar) {
                DB::table('jogos')->where('id', $jogo->id)->update(['rawg_id' => $resultado['id'], 'updated_at' => now()]);
                $existentes[$resultado['id']] = $jogo->id;
            }
        }
    }

    // ---------- 3. Jogos da RAWG: estúdio, plataformas, editoras (e imagens) ----------

    private function corrigirDaRawg(bool $aplicar, bool $imagens, ?callable $progresso): void
    {
        // Sem chave não há como comparar com a RAWG
        if (blank(config('services.rawg.key'))) {
            return;
        }

        foreach (DB::table('jogos')->whereNotNull('rawg_id')->orderBy('id')->get(['id', 'nome', 'rawg_id']) as $jogo) {
            $progresso && $progresso($jogo->nome);
            try {
                $this->estudiosAfetados[] = (int) DB::table('jogos')->where('id', $jogo->id)->value('estudio_id');
                // Sem aplicar, compara e desfaz: o relatório mostra o que seria corrigido
                $mudancas = $aplicar
                    ? $this->importador->sincronizarJogo($jogo->id, (int) $jogo->rawg_id, $imagens)
                    : $this->importador->compararJogo($jogo->id, (int) $jogo->rawg_id);
                if ($mudancas) {
                    $this->relatorio['corrigidos'][] = "{$jogo->nome}: " . implode('; ', $mudancas);
                }
            } catch (\Throwable $erro) {
                $this->relatorio['erros'][] = "{$jogo->nome}: " . RawgCliente::semChave($erro->getMessage());
            }
        }
    }

    // ---------- 4. Estúdios repetidos e vazios ----------

    private function arrumarEstudios(bool $aplicar): void
    {
        $grupos = DB::table('estudios')->orderByRaw('rawg_id is null')->orderBy('id')->get(['id', 'nome', 'rawg_id'])
            ->groupBy(fn ($estudio) => self::normalizar($estudio->nome));

        foreach ($grupos as $estudios) {
            if ($estudios->count() < 2) {
                continue;
            }
            $principal = $estudios->first(); // o da RAWG, se houver
            foreach ($estudios->slice(1) as $repetido) {
                $this->relatorio['estudios_juntados'][] = "{$repetido->nome} (#{$repetido->id} → #{$principal->id})";
                if ($aplicar) {
                    DB::transaction(function () use ($repetido, $principal) {
                        DB::table('jogos')->where('estudio_id', $repetido->id)->update(['estudio_id' => $principal->id]);
                        foreach (DB::table('seguidores_estudio')->where('estudio_id', $repetido->id)->get() as $seguidor) {
                            DB::table('seguidores_estudio')->insertOrIgnore([
                                'user_id' => $seguidor->user_id, 'estudio_id' => $principal->id,
                                'created_at' => $seguidor->created_at, 'updated_at' => now(),
                            ]);
                        }
                        DB::table('estudios')->where('id', $repetido->id)->delete();
                    });
                }
            }
        }

        // Também os estúdios que a correção do passo 3 deixou sem jogos
        // (ex.: a Feral Interactive, que só tinha portes)
        $vazios = DB::table('estudios')->whereIn('id', array_unique($this->estudiosAfetados))
            ->whereNotExists(fn ($sub) => $sub->from('jogos')->whereColumn('jogos.estudio_id', 'estudios.id'))
            ->get(['id', 'nome']);
        foreach ($vazios as $estudio) {
            $this->relatorio['estudios_apagados'][] = "{$estudio->nome} (#{$estudio->id})";
            if ($aplicar) {
                DB::table('estudios')->where('id', $estudio->id)->delete();
            }
        }
    }

    /** @param  Collection<int, object>  $jogos  @return array<string, object> */
    private function porNome(Collection $jogos): array
    {
        $porNome = [];
        foreach ($jogos as $jogo) {
            $porNome[self::normalizar($jogo->nome)] ??= $jogo;
        }

        return $porNome;
    }
}
