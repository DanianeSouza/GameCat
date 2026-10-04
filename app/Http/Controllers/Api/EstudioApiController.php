<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Queries\ApiQuery;

/**
 * Endpoints de leitura de estúdios para a API REST (routes/api.php).
 * Só leitura: criar, editar e apagar estúdios é feito no painel web.
 * Os campos devolvidos estão fixados em App\Queries\ApiQuery.
 */
class EstudioApiController extends Controller
{
    /** GET /api/estudios — lista paginada (15 por página), por ordem alfabética. */
    public function index(ApiQuery $api)
    {
        return response()->json($api->estudios());
    }

    /** GET /api/estudios/{id} — um estúdio, ou 404 em JSON se não existir. */
    public function show(int $id, ApiQuery $api)
    {
        $estudio = $api->estudioPorId($id);

        return $estudio ? response()->json($estudio) : response()->json(['message' => 'Estúdio não encontrado.'], 404);
    }
}
