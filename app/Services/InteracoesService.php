<?php

namespace App\Services;

use App\Support\Alternar;

/**
 * Botões "interruptor" de quem tem sessão: favorito, seguir um estúdio e
 * seguir outra pessoa. Cada chamada liga ou desliga (ver Support\Alternar)
 * e devolve true se ficou ligado.
 */
class InteracoesService
{
    public function favorito(int $jogoId, int $userId): bool
    {
        return Alternar::ligacao('favoritos', ['jogo_id' => $jogoId, 'user_id' => $userId]);
    }

    public function seguirEstudio(int $estudioId, int $userId): bool
    {
        return Alternar::ligacao('seguidores_estudio', ['estudio_id' => $estudioId, 'user_id' => $userId]);
    }

    public function seguirUtilizador(int $seguidoId, int $seguidorId): bool
    {
        return Alternar::ligacao('seguidores_utilizador', ['seguidor_id' => $seguidorId, 'seguido_id' => $seguidoId]);
    }
}
