<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Cache da lista completa de estúdios (usada nos menus de seleção em
 * jogos.create, jogos.edit e no filtro de jogos.index) — uma query
 * relativamente pesada de repetir em todos esses ecrãs, quando a lista de
 * estúdios raramente muda. Invalidada explicitamente sempre que um
 * estúdio é criado, atualizado ou apagado (ver EstudioService).
 */
class EstudiosCache
{
    const CHAVE = 'estudios.lista_completa.v3';
    const TTL_SEGUNDOS = 3600;

    /** @return \Illuminate\Support\Collection<int, object> Todos os estúdios por ordem alfabética. */
    public static function obter()
    {
        // A cache do Laravel 13 não guarda objetos (serializable_classes):
        // guarda-se um array de arrays e devolve-se como Collection de
        // objetos, que é o que as vistas usam ($estudio->nome).
        $linhas = Cache::get(self::CHAVE);

        if (! is_array($linhas)) {
            $linhas = DB::table('estudios')->orderBy('nome')->get()->map(fn ($estudio) => (array) $estudio)->all();
            Cache::put(self::CHAVE, $linhas, self::TTL_SEGUNDOS);
        }

        return collect($linhas)->map(fn ($estudio) => (object) $estudio);
    }

    /** Chamado sempre que um estúdio é criado, editado ou apagado. */
    public static function limpar(): void
    {
        Cache::forget(self::CHAVE);
    }
}
