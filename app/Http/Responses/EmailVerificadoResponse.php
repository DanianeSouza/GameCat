<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\VerifyEmailResponse;

/**
 * Depois de clicar no link do email, a pessoa vai para a página
 * "Email confirmado" (e não diretamente para o dashboard). É essa página
 * que avisa o separador que ficou à espera e, se ele existir, fecha-se
 * (ver resources/js/separadores.js).
 */
class EmailVerificadoResponse implements VerifyEmailResponse
{
    public function toResponse($request)
    {
        return $request->wantsJson()
            ? new JsonResponse('', 204)
            : redirect()->route('email.confirmado');
    }
}
