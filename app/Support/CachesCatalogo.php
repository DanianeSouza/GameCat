<?php

namespace App\Support;

use App\Queries\DashboardQuery;
use App\Queries\InicioQuery;
use Illuminate\Support\Facades\Cache;

/**
 * Todas as caches que dependem dos jogos e estúdios, num só sítio.
 *
 * Antes, cada operação limpava só algumas (apagar um estúdio, por exemplo,
 * deixava as secções do início e o fundo de capas a mostrar jogos que já
 * não existiam até a cache expirar). Agora quem muda o catálogo chama
 * CachesCatalogo::limpar() e fica tudo coerente.
 */
class CachesCatalogo
{
    public const FUNDO_CAPAS = 'fundo-capas';

    public static function limpar(): void
    {
        EstudiosCache::limpar();
        Cache::forget(InicioQuery::CACHE);
        Cache::forget(DashboardQuery::CACHE_ESTATISTICAS);
        Cache::forget(self::FUNDO_CAPAS);
    }
}
