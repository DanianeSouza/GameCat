<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Jogo;
use App\Queries\JogosQuery;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Endpoints de leitura de jogos para a API REST.
 *
 * index()/show() seguem a convenção DB::table() do resto do projeto.
 * pesquisar() usa o Eloquent (Jogo::search()) porque é isso que o
 * Laravel Scout exige para funcionar.
 */
class JogoApiController extends Controller
{
    /** GET /api/jogos — lista paginada de jogos com o nome do estúdio e as plataformas. */
    public function index(JogosQuery $consultas)
    {
        $jogos = DB::table('jogos')
            ->join('estudios', 'jogos.estudio_id', 'estudios.id')
            ->select('jogos.*', 'estudios.nome as estudio_nome')
            ->orderBy('jogos.nome')
            ->paginate(15);

        $jogos->setCollection($this->comPlataformas($consultas, $jogos->getCollection()));

        return response()->json($jogos);
    }

    /** GET /api/jogos/{id} — um jogo (com plataformas), ou 404 em JSON se não existir. */
    public function show($id, JogosQuery $consultas)
    {
        $jogo = DB::table('jogos')
            ->join('estudios', 'jogos.estudio_id', 'estudios.id')
            ->where('jogos.id', $id)
            ->select('jogos.*', 'estudios.nome as estudio_nome')
            ->first();

        if (! $jogo) {
            return response()->json(['message' => 'Jogo não encontrado.'], 404);
        }

        return response()->json($this->comPlataformas($consultas, collect([$jogo]))->first());
    }

    /**
     * Junta ->plataformas a cada jogo, só com nome, slug e família (sem ids
     * internos da tabela de ligação).
     */
    private function comPlataformas(JogosQuery $consultas, Collection $jogos): Collection
    {
        return $consultas->anexarPlataformas($jogos)->each(function ($jogo) {
            $jogo->plataformas = $jogo->plataformas->map(fn ($p) => ['nome' => $p->nome, 'slug' => $p->slug, 'familia' => $p->familia])->values();
        });
    }

    /**
     * Pesquisa pelo nome/género do jogo (Laravel Scout, driver "database":
     * SCOUT_DRIVER=database no .env).
     */
    public function pesquisar(Request $request)
    {
        $request->validate(['q' => 'required|string|min:2|max:100']);

        $jogos = Jogo::search($request->query('q'))->paginate(15);

        return response()->json($jogos);
    }
}
