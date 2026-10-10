<?php

namespace App\Services;

use App\Queries\JogosQuery;
use App\Support\Auditoria;
use App\Support\CachesCatalogo;
use App\Support\Ficheiros;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Alterações a estúdios (só administradores). Depois de cada alteração
 * limpa a cache da lista de estúdios usada nos menus de seleção.
 */
class EstudioService
{
    private const PASTA_LOGOS = 'estudios';

    public function __construct(private JogosQuery $jogos)
    {
    }

    /** @param  array<string, mixed>  $dados  nome e localização validados */
    public function criar(array $dados, ?UploadedFile $logo): int
    {
        $id = Ficheiros::substituir($logo, null, self::PASTA_LOGOS, fn (?string $caminho) => DB::table('estudios')->insertGetId(
            $this->colunas($dados) + ['logo' => $caminho, 'created_at' => now(), 'updated_at' => now()]
        ));

        Auditoria::registar('estudio.criado', "Estúdio #{$id} ({$dados['nome']})");
        CachesCatalogo::limpar();

        return $id;
    }

    /** @param  array<string, mixed>  $dados */
    public function atualizar(int $id, array $dados, ?UploadedFile $logo): void
    {
        $estudio = DB::table('estudios')->where('id', $id)->firstOrFail();

        Ficheiros::substituir($logo, $estudio->logo, self::PASTA_LOGOS, fn (?string $caminho) => DB::table('estudios')->where('id', $id)->update(
            $this->colunas($dados) + ['logo' => $caminho, 'updated_at' => now()]
        ));

        Auditoria::registar('estudio.atualizado', "Estúdio #{$id} ({$dados['nome']})");
        CachesCatalogo::limpar();
    }

    /**
     * Apaga o estúdio, os jogos dele (em cascata na base de dados) e todos
     * os ficheiros: logo, capas e galerias.
     *
     * @return bool false se o estúdio já não existia (apagado por outra pessoa)
     */
    public function apagar(int $id): bool
    {
        $estudio = DB::table('estudios')->where('id', $id)->first();

        if (! $estudio) {
            return false;
        }

        $idsJogos = DB::table('jogos')->where('estudio_id', $id)->pluck('id')->all();
        $ficheiros = array_filter([...$this->jogos->ficheiros($idsJogos), $estudio->logo]);

        DB::table('estudios')->where('id', $id)->delete();
        Storage::delete($ficheiros);

        Auditoria::registar('estudio.apagado', "Estúdio #{$id} ({$estudio->nome})");
        CachesCatalogo::limpar();

        return true;
    }

    /**
     * @param  array<string, mixed>  $dados
     * @return array<string, mixed>
     */
    private function colunas(array $dados): array
    {
        return [
            'nome' => $dados['nome'],
            'localizacao' => $dados['localizacao'] ?? null,
        ];
    }
}
