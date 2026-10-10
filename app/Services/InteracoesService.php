<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Botões "interruptor" de quem tem sessão: favorito, seguir um estúdio e
 * seguir outra pessoa. Cada clique liga ou desliga e devolve true se ficou
 * ligado.
 */
class InteracoesService
{
    public function favorito(int $jogoId, int $userId): bool
    {
        return $this->alternar('favoritos', ['jogo_id' => $jogoId, 'user_id' => $userId]);
    }

    public function seguirEstudio(int $estudioId, int $userId): bool
    {
        return $this->alternar('seguidores_estudio', ['estudio_id' => $estudioId, 'user_id' => $userId]);
    }

    public function seguirUtilizador(int $seguidoId, int $seguidorId): bool
    {
        return $this->alternar('seguidores_utilizador', ['seguidor_id' => $seguidorId, 'seguido_id' => $seguidoId]);
    }

    /**
     * Se a ligação existe, apaga-a; se não existe, cria-a.
     *
     * @param  array<string, int>  $chave  colunas que identificam a ligação
     */
    private function alternar(string $tabela, array $chave): bool
    {
        if (DB::table($tabela)->where($chave)->delete()) {
            return false;
        }

        // insertOrIgnore: dois cliques ao mesmo tempo não dão erro de chave duplicada
        DB::table($tabela)->insertOrIgnore($chave + ['created_at' => now(), 'updated_at' => now()]);

        return true;
    }
}
