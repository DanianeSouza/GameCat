<?php

namespace App\Http\Controllers;

use App\Http\Requests\RespostaRequest;
use App\Services\ComunidadeService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Respostas a uma review (conversa de um só nível, sem respostas a
 * respostas). Mesma regra de apagar que as reviews.
 */
class RespostaReviewController extends Controller
{
    public function __construct(private ComunidadeService $comunidade)
    {
    }

    /** Publica uma resposta (404 se a review não existir). */
    public function store(RespostaRequest $request, int $reviewId)
    {
        DB::table('reviews')->where('id', $reviewId)->firstOrFail();

        $this->comunidade->publicarResposta($reviewId, Auth::id(), $request->validated('comentario'));

        return back()->with('message', 'Resposta publicada!');
    }

    /** Apaga uma resposta: o autor, ou admin/moderador (Gate "apagar-resposta"). */
    public function destroy(int $id)
    {
        $resposta = DB::table('respostas_review')->where('id', $id)->first();
        abort_unless($resposta, 404);
        Gate::authorize('apagar-resposta', $resposta);

        $this->comunidade->apagarResposta($resposta, Auth::user());

        return back()->with('message', 'Resposta apagada!');
    }
}
