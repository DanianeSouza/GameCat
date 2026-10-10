<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )

    ->withMiddleware(function (Middleware $middleware): void {
        // ForcarHttps vem primeiro: um pedido http é logo redirecionado
        $middleware->web(prepend: [\App\Http\Middleware\ForcarHttps::class]);
        $middleware->api(prepend: [\App\Http\Middleware\ForcarHttps::class]);

        // Só aceita pedidos para o domínio do APP_URL (fora do ambiente
        // local): protege os links dos emails contra cabeçalhos Host falsos.
        $middleware->trustHosts();

        // Cabeçalhos de segurança em todas as respostas, incluindo erros (401, 404...)
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);

        $middleware->web(append: [
            \App\Http\Middleware\IgnorarFiltrosEmArray::class,
            \App\Http\Middleware\SetLocale::class,
            \App\Http\Middleware\ProtecaoFormulariosPublicos::class,
            // Email repetido no registo: não o diz no ecrã (avisa o dono por email)
            \App\Http\Middleware\RegistoNeutro::class,
            // Contas suspensas pelo administrador saem logo (ver GestaoUtilizadoresService)
            \App\Http\Middleware\BloquearContasSuspensas::class,
        ]);
        $middleware->api(append: [\App\Http\Middleware\BloquearContasSuspensas::class . ':api']);

        // API: 60 pedidos por minuto por token (ou IP), ver AppServiceProvider
        $middleware->throttleApi();

        $middleware->alias([
            'admin' => \App\Http\Middleware\EnsureUserIsAdmin::class,
            'moderator' => \App\Http\Middleware\EnsureUserIsModerator::class,
            'exigir2fa' => \App\Http\Middleware\Exigir2faPapeis::class,
        ]);
    })

    ->withExceptions(function (Exceptions $exceptions): void {
        // Erros em JSON na API, na pesquisa rápida e no ranking (chamados por fetch)
        $exceptions->shouldRenderJsonWhen(
            fn(Request $request) => $request->is('api/*') || $request->routeIs('pesquisa.*', 'descanso.ranking', 'descanso.partida', 'descanso.pontuacao'),
        );
    })->create();
