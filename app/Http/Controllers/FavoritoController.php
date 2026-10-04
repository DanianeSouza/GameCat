<?php

namespace App\Http\Controllers;

use App\Queries\JogosQuery;
use App\Support\Alternar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Botão "Favorito" (lista "quero jogar") na ficha do jogo. */
class FavoritoController extends Controller
{
    /** Adiciona ou remove o jogo dos favoritos (404 se o jogo não existir). */
    public function toggle(Request $request, int $jogoId, JogosQuery $jogos)
    {
        $jogos->encontrar($jogoId);

        $adicionado = Alternar::ligacao('favoritos', ['jogo_id' => $jogoId, 'user_id' => Auth::id()]);
        $mensagem = $adicionado ? 'Adicionado aos favoritos!' : 'Removido dos favoritos.';

        // O botão usa fetch (sem recarregar a página, para a animação se ver);
        // sem JavaScript, o formulário normal volta à ficha com a mensagem
        if ($request->expectsJson()) {
            return response()->json(['favorito' => $adicionado, 'mensagem' => $mensagem]);
        }

        return back()->with('message', $mensagem);
    }
}
