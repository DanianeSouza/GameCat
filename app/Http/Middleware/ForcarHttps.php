<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Em produção, qualquer pedido por http:// é redirecionado (301) para o
 * mesmo endereço em https://, para que passwords, cookies de sessão e
 * dados pessoais viajem sempre cifrados.
 *
 * Ligado com config('seguranca.forcar_https'). Se o site estiver atrás de
 * um proxy (Cloudflare, load balancer), é preciso confiar no proxy
 * (TrustProxies) para o Laravel saber que o pedido original era https.
 */
class ForcarHttps
{
    public function handle(Request $request, Closure $next): Response
    {
        if (config('seguranca.forcar_https') && ! $request->isSecure()) {
            return redirect()->secure($request->getRequestUri(), 301);
        }

        return $next($request);
    }
}
