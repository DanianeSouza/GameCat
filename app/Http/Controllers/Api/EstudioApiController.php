<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

/**
 * Endpoints de leitura de estúdios para a API REST (routes/api.php).
 * Só leitura: criar, editar e apagar estúdios é feito no painel web.
 */
class EstudioApiController extends Controller
{
    /** GET /api/estudios — lista paginada (15 por página), por ordem alfabética. */
    public function index()
    {
        $estudios = DB::table('estudios')->orderBy('nome')->paginate(15);

        return response()->json($estudios);
    }

    /** GET /api/estudios/{id} — um estúdio, ou 404 em JSON se não existir. */
    public function show($id)
    {
        $estudio = DB::table('estudios')->where('id', $id)->first();

        if (! $estudio) {
            return response()->json(['message' => 'Estúdio não encontrado.'], 404);
        }

        return response()->json($estudio);
    }
}
