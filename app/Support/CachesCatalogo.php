<?php

namespace App\Support;

use App\Queries\DashboardQuery;
use App\Queries\EstudiosQuery;
use App\Queries\InicioQuery;
use Illuminate\Support\Facades\Cache;

/**
 * Todas as caches que dependem dos jogos e estúdios, num só sítio: quem
 * muda o catálogo chama CachesCatalogo::limpar() e as listas, o início e
 * as estatísticas deixam logo de mostrar dados antigos.
 */
class CachesCatalogo
{
    public static function limpar(): void
    {
        Cache::forget(EstudiosQuery::CACHE_MENUS);
        Cache::forget(InicioQuery::CACHE);
        Cache::forget(InicioQuery::CACHE_FUNDO);
        Cache::forget(DashboardQuery::CACHE_ESTATISTICAS);
    }
}
