<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Páginas à volta da confirmação do email (o link em si é tratado pelo Fortify).
 */
class VerificacaoEmailController extends Controller
{
    /**
     * Perguntado de vez em quando pela página "Verifica o teu email": se o
     * link foi aberto noutro browser ou no telemóvel, esta página avança sozinha.
     */
    public function estado(Request $request): JsonResponse
    {
        return response()->json(['verificado' => $request->user()->hasVerifiedEmail()]);
    }

    /** Aberta pelo link do email, num separador novo. */
    public function confirmado(Request $request)
    {
        // Para onde a pessoa queria ir antes de lhe pedirem a confirmação
        $destino = $request->session()->pull('url.intended', route('dashboard'));

        return view('auth.email-confirmado', ['destino' => $destino]);
    }
}
