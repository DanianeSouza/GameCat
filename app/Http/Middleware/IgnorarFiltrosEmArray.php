<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Os filtros das listagens (?search=, ?ordem=, ?genero=...) são texto.
 * Um endereço como "?ordem[]=x" faria deles um array e as páginas
 * rebentavam com erro 500 (no controller ou ao escrever o valor na vista).
 * Aqui esses valores são simplesmente ignorados. Só "ids" (comparar
 * jogos) pode ser uma lista.
 */
class IgnorarFiltrosEmArray
{
    private const LISTAS = ['ids'];

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET')) {
            foreach ($request->query->all() as $chave => $valor) {
                if (is_array($valor) && ! in_array($chave, self::LISTAS, true)) {
                    $request->query->remove($chave);
                }
            }
        }

        return $next($request);
    }
}
