<?php

namespace App\Http\Controllers;

use App\Queries\ComunidadeQuery;
use App\Http\Requests\DenunciaRequest;
use App\Queries\DenunciasQuery;
use App\Services\ComunidadeService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

/**
 * Denúncias de reviews (moderação).
 *
 * Qualquer utilizador autenticado denuncia reviews de OUTRAS pessoas.
 * Admin e moderador veem a fila (admin/denuncias) e decidem apagar a
 * review (reviews.destroy) ou ignorar as denúncias.
 */
class DenunciaController extends Controller
{
    public function __construct(private ComunidadeService $comunidade)
    {
    }

    /** Fila de moderação: reviews denunciadas, as mais denunciadas primeiro. */
    public function index(DenunciasQuery $denuncias)
    {
        return view('admin.denuncias.index', ['reviewsDenunciadas' => $denuncias->fila()]);
    }

    /** Denuncia uma review (uma vez por pessoa; nunca a própria — auditoria B6). */
    public function store(DenunciaRequest $request, int $reviewId, ComunidadeQuery $consultas)
    {
        $review = $consultas->review($reviewId);

        if (Gate::denies('denunciar-review', $review)) {
            return back()->with('message', 'Não podes denunciar a tua própria review.');
        }

        $registada = $this->comunidade->denunciar($reviewId, Auth::id(), $request->validated('motivo'));

        return back()->with('message', $registada
            ? 'Denúncia enviada. Obrigado por ajudares a manter a comunidade saudável.'
            : 'Já denunciaste esta review.');
    }

    /** Mantém a review e tira-a da fila. */
    public function ignorar(int $reviewId)
    {
        $this->comunidade->ignorarDenuncias($reviewId);

        return back()->with('message', 'Denúncias ignoradas.');
    }
}
