<?php

namespace App\Services;

use App\Support\Auditoria;
use App\Support\Imagens;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Galeria de imagens (screenshots) de um jogo.
 *
 * Só administradores alteram a galeria (rotas /admin); cada alteração fica
 * na auditoria. As imagens são gravadas sem metadados (EXIF).
 */
class GaleriaService
{
    private const PASTA = 'jogos/galeria';

    /** @param  array<int, UploadedFile>  $imagens  já validadas (GaleriaRequest) */
    public function adicionar(object $jogo, array $imagens): void
    {
        // Primeiro os ficheiros, depois todas as linhas numa transação. Se
        // algo falhar a meio, os ficheiros já guardados são apagados: não
        // ficam imagens órfãs no disco nem metade da galeria gravada.
        $caminhos = [];
        try {
            foreach ($imagens as $imagem) {
                $caminhos[] = $caminho = Storage::putFile(self::PASTA, $imagem);
                Imagens::limparMetadados($caminho); // sem EXIF (localização GPS)
                Imagens::criarMiniatura($caminho);
            }

            DB::transaction(fn () => DB::table('imagens_jogo')->insert(array_map(fn ($caminho) => [
                'jogo_id' => $jogo->id,
                'caminho' => $caminho,
                'created_at' => now(),
                'updated_at' => now(),
            ], $caminhos)));
        } catch (\Throwable $erro) {
            array_map(fn ($caminho) => Imagens::apagar($caminho), $caminhos);
            throw $erro;
        }

        Auditoria::registar('galeria.imagens_adicionadas', count($imagens) . " imagem(ns) no jogo #{$jogo->id} ({$jogo->nome})");
    }

    /** Remove a imagem do disco e da base de dados (404 se não existir). */
    public function remover(int $imagemId): void
    {
        $imagem = DB::table('imagens_jogo')->where('id', $imagemId)->firstOrFail();

        DB::table('imagens_jogo')->where('id', $imagemId)->delete();
        Imagens::apagar($imagem->caminho);

        Auditoria::registar('galeria.imagem_removida', "Imagem #{$imagemId} do jogo #{$imagem->jogo_id}");
    }
}
