<?php

namespace App\Http\Controllers;

use App\Queries\EstudiosQuery;
use App\Support\Alternar;
use Illuminate\Support\Facades\Auth;

/**
 * Botão "Seguir" de um estúdio. Quem segue recebe um email quando o
 * estúdio lança um jogo novo (ver JogoService::criar).
 */
class SeguidorEstudioController extends Controller
{
    /** Começa ou deixa de seguir o estúdio (404 se não existir). */
    public function toggle(int $estudioId, EstudiosQuery $estudios)
    {
        $estudios->encontrar($estudioId);

        $aSeguir = Alternar::ligacao('seguidores_estudio', ['estudio_id' => $estudioId, 'user_id' => Auth::id()]);

        return back()->with('message', $aSeguir
            ? 'A seguir este estúdio! Vais receber um email quando lançar um novo jogo.'
            : 'Deixaste de seguir este estúdio.');
    }
}
