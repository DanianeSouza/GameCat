<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cabeçalhos de segurança enviados em todas as respostas web.
 */
class SecurityHeaders
{
    /**
     * Executado em cada pedido, antes do controller.
     *
     * - Content-Security-Policy (CSP): lista do que a página pode carregar.
     *   Scripts só do próprio site ou inline com o nonce desta resposta
     *   (Vite::cspNonce(), que o @vite também usa); nada de onclick="...".
     *   Os estilos inline continuam permitidos (as animações usam style).
     *   Imagens e vídeos podem vir de https (capas e trailers da RAWG).
     * - X-Frame-Options: impede que a aplicação seja carregada dentro de
     *   um <iframe> noutro site (proteção contra clickjacking).
     * - X-Content-Type-Options: o browser não "adivinha" o tipo dos
     *   ficheiros (evita que um upload seja executado como script).
     * - Referrer-Policy: ao sair para outro site, só envia o domínio, não
     *   o endereço completo da página.
     * - Permissions-Policy: o site não pede câmara, microfone nem
     *   localização.
     * - Strict-Transport-Security (HSTS, só em https): durante 1 ano o
     *   browser recusa abrir o site por http, mesmo que alguém escreva
     *   http:// ou um atacante tente "descer" a ligação.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // O nonce tem de existir antes de a vista ser desenhada
        $nonce = config('seguranca.csp') ? Vite::useCspNonce() : null;

        $response = $next($request);

        if ($nonce) {
            $response->headers->set('Content-Security-Policy', $this->politica($nonce));
        }

        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=' . config('seguranca.hsts_segundos') . '; includeSubDomains');
        }

        return $response;
    }

    private function politica(string $nonce): string
    {
        // Com "npm run dev", os scripts e o recarregamento vêm do servidor do Vite
        $vite = '';
        if (Vite::isRunningHot()) {
            $url = rtrim(trim((string) @file_get_contents(public_path('hot'))), '/');
            $vite = ' ' . $url . ' ' . preg_replace('#^http#', 'ws', $url);
        }

        return implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}'" . $vite,
            "style-src 'self' 'unsafe-inline'" . $vite,
            "img-src 'self' data: blob: https:",
            "media-src 'self' blob: https:",
            "font-src 'self' data:",
            "connect-src 'self'" . $vite,
            "worker-src 'self' blob:",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'self'",
        ]);
    }
}
