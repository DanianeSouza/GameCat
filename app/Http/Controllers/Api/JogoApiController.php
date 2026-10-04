<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Jogo;
use App\Queries\ApiQuery;
use Illuminate\Http\Request;

/**
 * Endpoints de leitura de jogos para a API REST. Os campos devolvidos estão
 * fixados em App\Queries\ApiQuery (nada de "jogos.*").
 */
class JogoApiController extends Controller
{
    /** GET /api/jogos — lista paginada de jogos com o estúdio e as plataformas. */
    public function index(ApiQuery $api)
    {
        return response()->json($api->jogos());
    }

    /** GET /api/jogos/{id} — um jogo (com plataformas), ou 404 em JSON se não existir. */
    public function show(int $id, ApiQuery $api)
    {
        $jogo = $api->jogo($id);

        return $jogo ? response()->json($jogo) : response()->json(['message' => 'Jogo não encontrado.'], 404);
    }

    /**
     * Pesquisa pelo nome/género do jogo (Laravel Scout, driver "database":
     * SCOUT_DRIVER=database no .env). O Scout só dá os ids; os campos vêm
     * do ApiQuery, como nos outros endpoints.
     */
    public function pesquisar(Request $request, ApiQuery $api)
    {
        $request->validate(['q' => 'required|string|min:2|max:100']);

        $pagina = Jogo::search($request->query('q'))->paginate(15);

        return response()->json($pagina->setCollection($api->jogosPorIds($pagina->getCollection()->pluck('id')->all())));
    }
}
