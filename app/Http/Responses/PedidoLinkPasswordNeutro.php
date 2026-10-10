<?php

namespace App\Http\Responses;

use Illuminate\Support\Facades\Password;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;

/**
 * "Esqueci-me da password": a resposta é sempre a mesma, exista ou não uma
 * conta com o email indicado. Uma mensagem diferente ("Não encontrámos
 * nenhum utilizador", ou o "aguarde um pouco" que só aparece a contas que
 * existem) deixaria descobrir que emails estão registados.
 *
 * Erros que não revelam nada (ex.: email mal escrito) continuam a aparecer,
 * porque esses são apanhados pela validação antes de chegar aqui.
 */
class PedidoLinkPasswordNeutro implements FailedPasswordResetLinkRequestResponse
{
    public function __construct(private string $status)
    {
    }

    public function toResponse($request)
    {
        $mensagem = trans(Password::RESET_LINK_SENT);

        if ($request->wantsJson()) {
            return response()->json(['message' => $mensagem]);
        }

        return back()->with('status', $mensagem);
    }
}
