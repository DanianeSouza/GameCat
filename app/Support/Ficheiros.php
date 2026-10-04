<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Guardar e substituir ficheiros enviados (capas, logótipos, avatares).
 *
 * Garante duas coisas que antes estavam espalhadas pelos controllers:
 *   1. o ficheiro antigo é apagado quando é substituído (sem ficheiros órfãos);
 *   2. se a gravação na base de dados falhar, o ficheiro novo é apagado
 *      (não fica lixo no disco nem um registo a apontar para nada);
 *   3. a imagem é gravada sem metadados (EXIF com a localização GPS).
 */
class Ficheiros
{
    /**
     * Guarda $novo na pasta e corre $gravar($caminho). Só depois de a
     * gravação correr bem é que apaga $antigo.
     *
     * @param  callable(?string): mixed  $gravar  recebe o caminho a gravar na BD
     * @return mixed o que $gravar devolver
     */
    public static function substituir(?UploadedFile $novo, ?string $antigo, string $pasta, callable $gravar): mixed
    {
        if (! $novo) {
            return $gravar($antigo);
        }

        $caminho = Storage::putFile($pasta, $novo);
        Imagens::limparMetadados($caminho); // sem EXIF (localização GPS das fotos)

        try {
            $resultado = $gravar($caminho);
        } catch (\Throwable $erro) {
            Storage::delete($caminho);
            throw $erro;
        }

        if ($antigo) {
            Imagens::apagar($antigo); // o ficheiro e a miniatura (se houver)
        }

        return $resultado;
    }
}
