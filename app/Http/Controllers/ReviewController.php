<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReviewRequest;
use App\Queries\JogosQuery;
use App\Services\ComunidadeService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Reviews de um jogo (uma por utilizador: voltar a submeter atualiza).
 * Regras de negócio em ComunidadeService; permissões nos Gates.
 */
class ReviewController extends Controller
{
    public function __construct(private ComunidadeService $comunidade)
    {
    }

    /** Cria ou atualiza a review do utilizador (404 se o jogo não existir). */
    public function store(ReviewRequest $request, int $jogoId, JogosQuery $jogos)
    {
        $jogos->encontrar($jogoId);

        $this->comunidade->guardarReview($jogoId, Auth::id(), $request->validated());

        return back()->with('message', 'Review guardada com sucesso!');
    }

    /**
     * Apaga uma review: o autor apaga a sua; admin e moderador apagam
     * qualquer uma (Gate "apagar-review"). Os outros recebem 403.
     */
    public function destroy(int $id)
    {
        $review = DB::table('reviews')->where('id', $id)->first();
        abort_unless($review, 404);
        Gate::authorize('apagar-review', $review);

        $this->comunidade->apagarReview($review, Auth::user());

        return back()->with('message', 'Review apagada!');
    }
}
