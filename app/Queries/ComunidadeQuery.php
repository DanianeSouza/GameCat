<?php

namespace App\Queries;

use Illuminate\Support\Facades\DB;

/**
 * Reviews e respostas pelo id, para os controllers verificarem as
 * permissões (Gates) antes de chamar o ComunidadeService.
 */
class ComunidadeQuery
{
    /** A review, ou 404. */
    public function review(int $id): object
    {
        return DB::table('reviews')->where('id', $id)->first() ?? abort(404);
    }

    /** A resposta, ou 404. */
    public function resposta(int $id): object
    {
        return DB::table('respostas_review')->where('id', $id)->first() ?? abort(404);
    }
}
