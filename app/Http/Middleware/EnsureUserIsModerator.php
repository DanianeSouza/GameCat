<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * Deixa passar administradores E moderadores (alias "moderator" nas rotas).
 *
 * Usado nas rotas da fila de denúncias — ver routes/web.php. A regra está
 * no Gate "moderar" (PermissoesServiceProvider).
 */
class EnsureUserIsModerator
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(Gate::allows('moderar'), 403);

        return $next($request);
    }
}
