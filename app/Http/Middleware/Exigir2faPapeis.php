<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Administradores e moderadores (contas com mais poder) só usam as áreas
 * de gestão depois de ativarem a autenticação de dois fatores (2FA).
 * Assim, uma password roubada não chega para apagar o catálogo ou mudar
 * papéis. Ligado com EXIGIR_2FA_PAPEIS=true (config/seguranca.php).
 *
 * Aplicado às rotas /admin (routes/web.php). Sem 2FA, a pessoa é levada
 * para o perfil, onde o pode ativar.
 */
class Exigir2faPapeis
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (config('seguranca.exigir_2fa_papeis') && $user?->podeModerar() && ! $user->hasEnabledTwoFactorAuthentication()) {
            return redirect()->route('profile.edit')
                ->with('aviso', 'Para usar a área de gestão tens de ativar primeiro a autenticação de dois fatores (2FA).');
        }

        return $next($request);
    }
}
