<?php

namespace App\Http\Controllers;

use App\Queries\UtilizadoresQuery;
use App\Services\InteracoesService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

/** Botão "Seguir" no perfil público de outro utilizador. */
class SeguidorUtilizadorController extends Controller
{
    /** Começa ou deixa de seguir (ninguém se segue a si próprio). */
    public function toggle(int $id, UtilizadoresQuery $utilizadores, InteracoesService $interacoes)
    {
        // Contas suspensas ou apagadas não se podem seguir (404, como se não existissem)
        $seguido = $utilizadores->seguivel($id);

        if (Gate::denies('seguir-utilizador', $seguido)) {
            return back()->with('message', 'Não te podes seguir a ti próprio.');
        }

        $aSeguir = $interacoes->seguirUtilizador($seguido->id, Auth::id());

        return back()->with('message', $aSeguir ? "Estás a seguir {$seguido->name}." : "Deixaste de seguir {$seguido->name}.");
    }
}
