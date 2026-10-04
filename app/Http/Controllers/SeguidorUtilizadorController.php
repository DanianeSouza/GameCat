<?php

namespace App\Http\Controllers;

use App\Support\Alternar;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/** Botão "Seguir" no perfil público de outro utilizador. */
class SeguidorUtilizadorController extends Controller
{
    /** Começa ou deixa de seguir (ninguém se segue a si próprio). */
    public function toggle(int $id)
    {
        $seguido = DB::table('users')->where('id', $id)->select('id', 'name')->firstOrFail();

        if (Gate::denies('seguir-utilizador', $seguido)) {
            return back()->with('message', 'Não te podes seguir a ti próprio.');
        }

        $aSeguir = Alternar::ligacao('seguidores_utilizador', ['seguidor_id' => Auth::id(), 'seguido_id' => $seguido->id]);

        return back()->with('message', $aSeguir ? "Estás a seguir {$seguido->name}." : "Deixaste de seguir {$seguido->name}.");
    }
}
