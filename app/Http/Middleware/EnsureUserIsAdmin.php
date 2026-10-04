<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * Deixa passar apenas administradores (alias "admin" nas rotas).
 *
 * Usado no grupo /admin de routes/web.php: gestão de estúdios, jogos,
 * utilizadores, exportações CSV e registo de auditoria. Quem não tem
 * permissão recebe 403 (página "Acesso negado").
 *
 * A regra em si está no Gate "gerir-catalogo" (PermissoesServiceProvider),
 * para ser a mesma usada nas vistas com @can.
 */
class EnsureUserIsAdmin
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(Gate::allows('gerir-catalogo'), 403);

        return $next($request);
    }
}
