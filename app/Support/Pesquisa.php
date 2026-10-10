<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;

/**
 * Ajudas para pesquisas de texto com LIKE.
 *
 * No LIKE, "%" e "_" são curingas: pesquisar "%" devolveria a tabela
 * inteira. Aqui são "escapados" com "!" e o ESCAPE vai na própria
 * consulta, por isso funciona igual em MySQL e SQLite (usado nos testes).
 */
class Pesquisa
{
    /** Filtra a consulta pelos registos cuja $coluna contém $texto (em qualquer posição). */
    public static function contem(Builder $consulta, string $coluna, string $texto): Builder
    {
        return $consulta->whereRaw("{$coluna} LIKE ? ESCAPE '!'", ['%' . self::escapar($texto) . '%']);
    }

    /** Escapa os curingas do LIKE (% e _) para serem procurados como texto. */
    public static function escapar(string $texto): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $texto);
    }
}
