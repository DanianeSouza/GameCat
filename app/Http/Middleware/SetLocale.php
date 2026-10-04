<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * Escolhe o idioma da interface (pt ou en) a partir do browser do visitante.
 */
class SetLocale
{
    // Idiomas que a aplicação tem traduzidos
    protected array $idiomasSuportados = ['pt', 'en'];

    /**
     * Executado em cada pedido, antes do controller.
     *
     * Define o idioma da aplicação de acordo com a preferência enviada
     * pelo browser do utilizador (cabeçalho Accept-Language), caindo
     * para o idioma predefinido da app quando o browser pede um idioma
     * que ainda não temos traduzido.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $idioma = $request->getPreferredLanguage($this->idiomasSuportados);

        App::setLocale($idioma ?? config('app.locale'));

        return $next($request);
    }
}
