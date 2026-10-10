<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\NovoJogoNotification;
use App\Queries\JogosQuery;
use App\Support\Auditoria;
use App\Support\CachesCatalogo;
use App\Support\Ficheiros;
use App\Support\Imagens;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

/**
 * Alterações a jogos: criar, atualizar e apagar.
 *
 * Cada método trata do caso completo: ficheiro da capa, gravação na base
 * de dados, registo de auditoria e (ao criar) aviso aos seguidores do
 * estúdio. Os controllers só passam dados já validados (JogoRequest).
 */
class JogoService
{
    /** Pasta (no disco "public") onde ficam as capas. */
    private const PASTA_CAPAS = 'jogos';

    public function __construct(private JogosQuery $jogos)
    {
    }

    /**
     * @param  array<string, mixed>  $dados  campos validados, sem a capa
     * @return int id do jogo criado
     */
    public function criar(array $dados, ?UploadedFile $capa): int
    {
        // Jogo + plataformas numa só transação: ou fica tudo gravado ou
        // nada (e o Ficheiros apaga a capa nova se falhar)
        $jogoId = Ficheiros::substituir($capa, null, self::PASTA_CAPAS, fn (?string $caminho) => DB::transaction(function () use ($dados, $caminho) {
            $id = DB::table('jogos')->insertGetId(
                $this->colunas($dados) + ['capa' => $caminho, 'cor' => Imagens::corDominante($caminho), 'created_at' => now(), 'updated_at' => now()]
            );
            $this->guardarPlataformas($id, $dados['plataformas'] ?? []);

            return $id;
        }));

        Imagens::criarMiniatura(DB::table('jogos')->where('id', $jogoId)->value('capa'));

        Auditoria::registar('jogo.criado', "Jogo #{$jogoId} ({$dados['nome']})");
        CachesCatalogo::limpar(); // início, fundo de capas, estatísticas

        $this->avisarSeguidores($jogoId, (int) $dados['estudio_id'], $dados['nome']);

        return $jogoId;
    }

    /**
     * Atualiza o jogo. Sem capa nova mantém a atual; com capa nova, a
     * antiga é apagada do disco.
     *
     * @param  array<string, mixed>  $dados
     */
    public function atualizar(int $id, array $dados, ?UploadedFile $capa): void
    {
        $jogo = DB::table('jogos')->where('id', $id)->firstOrFail();

        Ficheiros::substituir($capa, $jogo->capa, self::PASTA_CAPAS, fn (?string $caminho) => DB::transaction(function () use ($id, $dados, $caminho, $jogo) {
            DB::table('jogos')->where('id', $id)->update(
                $this->colunas($dados) + ['capa' => $caminho, 'cor' => $caminho === $jogo->capa ? $jogo->cor : Imagens::corDominante($caminho), 'updated_at' => now()]
            );
            $this->guardarPlataformas($id, $dados['plataformas'] ?? []);
        }));
        if ($capa) {
            Imagens::criarMiniatura(DB::table('jogos')->where('id', $id)->value('capa'));
        }

        Auditoria::registar('jogo.atualizado', "Jogo #{$id} ({$dados['nome']})");
        CachesCatalogo::limpar(); // início, fundo de capas, estatísticas
    }

    /**
     * Apaga o jogo e os ficheiros dele (capa + galeria). A base de dados
     * apaga em cascata reviews, favoritos e imagens; os ficheiros no disco
     * têm de ser apagados à mão.
     *
     * @return object o jogo apagado (para o controller saber o estúdio)
     */
    public function apagar(int $id): object
    {
        $jogo = DB::table('jogos')->where('id', $id)->firstOrFail();
        $ficheiros = $this->jogos->ficheiros([$id]);

        DB::table('jogos')->where('id', $id)->delete();
        Storage::delete($ficheiros);

        Auditoria::registar('jogo.apagado', "Jogo #{$id} ({$jogo->nome})");
        CachesCatalogo::limpar(); // início, fundo de capas, estatísticas

        return $jogo;
    }

    /**
     * Lista explícita das colunas gravadas: mesmo que o pedido traga
     * campos a mais, só estes chegam à base de dados.
     *
     * @param  array<string, mixed>  $dados
     * @return array<string, mixed>
     */
    private function colunas(array $dados): array
    {
        return [
            'nome' => $dados['nome'],
            'descricao' => $dados['descricao'] ?? null,
            'data_lancamento' => $dados['data_lancamento'],
            'genero' => $dados['genero'] ?? null,
            'pegi' => $dados['pegi'] ?? null,
            'premios' => $dados['premios'] ?? null,
            'estudio_id' => $dados['estudio_id'],
        ];
    }

    /**
     * Substitui as plataformas do jogo pelas escolhidas no formulário
     * (tabela de ligação jogo_plataforma).
     *
     * @param  array<int, mixed>  $plataformas  ids de plataformas
     */
    private function guardarPlataformas(int $jogoId, array $plataformas): void
    {
        DB::table('jogo_plataforma')->where('jogo_id', $jogoId)->delete();

        $linhas = collect($plataformas)->unique()->map(fn ($id) => ['jogo_id' => $jogoId, 'plataforma_id' => (int) $id]);
        if ($linhas->isNotEmpty()) {
            DB::table('jogo_plataforma')->insert($linhas->all());
        }
    }

    /**
     * Envia um email aos utilizadores que seguem o estúdio.
     *
     * Se o servidor de email falhar, o jogo já está criado: o erro fica
     * em storage/logs/laravel.log em vez de mostrar um erro 500 ao admin.
     */
    private function avisarSeguidores(int $jogoId, int $estudioId, string $nomeJogo): void
    {
        $idsSeguidores = DB::table('seguidores_estudio')->where('estudio_id', $estudioId)->pluck('user_id');

        if ($idsSeguidores->isEmpty()) {
            return;
        }

        // Notification::send() precisa de Models User (com a trait
        // Notifiable), não dos objetos simples que DB::table() devolve.
        $seguidores = User::whereIn('id', $idsSeguidores)->get();
        $nomeEstudio = DB::table('estudios')->where('id', $estudioId)->value('nome');

        try {
            Notification::send($seguidores, new NovoJogoNotification((object) ['id' => $jogoId, 'nome' => $nomeJogo], $nomeEstudio));
        } catch (\Throwable $erro) {
            Log::warning('Falha ao enviar emails de novo jogo aos seguidores.', [
                'jogo_id' => $jogoId,
                'erro' => $erro->getMessage(),
            ]);
        }
    }
}
