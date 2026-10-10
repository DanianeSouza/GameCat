<?php

namespace App\Providers;

use App\Queries\DenunciasQuery;
use App\Queries\InicioQuery;
use App\Queries\PesquisaRapidaQuery;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/**
 * Configuração geral da aplicação, carregada em todos os pedidos.
 */
class AppServiceProvider extends ServiceProvider
{
    /**
     * Registo de serviços no contentor (nada a registar por agora).
     */
    public function register(): void
    {
        //
    }

    /**
     * Configuração feita no arranque de cada pedido.
     */
    public function boot(): void
    {
        // Número de reviews denunciadas, mostrado como badge no menu de
        // admins e moderadores. Vem por View Composer para a vista não
        // fazer consultas à base de dados (ver DenunciasQuery).
        // once(): o menu aparece em mais do que um sítio, a consulta só corre uma vez
        View::composer('partials.nav', function ($view) {
            if (Auth::user()?->can('moderar')) {
                $view->with('totalDenunciasPendentes', once(fn () => app(DenunciasQuery::class)->totalPendentes()));
            }
        });

        // Gaveta: as 5 últimas pesquisas de quem tem sessão
        View::composer('partials.gaveta', function ($view) {
            $view->with('pesquisasGaveta', Auth::id() ? app(PesquisaRapidaQuery::class)->recentes(Auth::id(), 5) : []);
        });

        // Capas do fundo decorativo dos cabeçalhos (partials/fundo-capas)
        View::composer('partials.fundo-capas', function ($view) {
            $view->with('capasFundo', app(InicioQuery::class)->capasFundo());
        });

        // Atalhos das vistas (ver App\Support\Texto):
        //   @contar($total, 'jogo')   → "1 jogo" / "3 jogos"
        //   @haQuanto($data)          → "há 3 dias"
        Blade::directive('contar', fn (string $argumentos) => "<?php echo e(\\App\\Support\\Texto::contar({$argumentos})); ?>");
        Blade::directive('haQuanto', fn (string $argumentos) => "<?php echo e(\\App\\Support\\Texto::haQuanto({$argumentos})); ?>");

        // Regras de password (registo, alteração e recuperação): mínimo 8
        // caracteres, com letras e números
        Password::defaults(fn () => Password::min(8)->letters()->numbers());

        // Login da API (POST /api/login): no máximo 5 tentativas por minuto
        // para o mesmo email a partir do mesmo IP, igual ao login web
        // (ver FortifyServiceProvider). A partir da 6.ª, responde 429.
        RateLimiter::for('api-login', function (Request $request) {
            $chave = Str::transliterate(Str::lower((string) $request->input('email'))) . '|' . $request->ip();

            // E 30 por minuto por IP (muitos emails diferentes a partir do mesmo sítio)
            return [Limit::perMinute(5)->by($chave), Limit::perMinute(30)->by('api-ip|' . $request->ip())];
        });

        // Resto da API: 60 pedidos por minuto por utilizador (ou por IP sem
        // token). Trava scripts que tentem descarregar o catálogo em massa.
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(60)->by($request->user()?->id ?: $request->ip()));

        // Escritas da comunidade (reviews, respostas, denúncias, imagens):
        // 10 por minuto por utilizador. Uma pessoa nunca chega lá; um bot
        // a fazer spam é travado com erro 429.
        RateLimiter::for('comunidade', fn (Request $request) => Limit::perMinute(10)->by($request->user()?->id ?: $request->ip()));

        // Todos os {id} das rotas são números: "/jogos/abc" dá 404 em vez
        // de um erro 500 (TypeError no controller).
        Route::pattern('id', '[0-9]+');

        // Toggles (favoritos, gostos, seguir): no máximo 60 por minuto
        RateLimiter::for('alternar', fn (Request $request) => Limit::perMinute(60)->by($request->user()?->id ?: $request->ip()));

        // Em produção, todos os links gerados (route(), asset(), url()) usam https
        if (config('seguranca.forcar_https')) {
            URL::forceScheme('https');
        }

        // Fora do ambiente local, os links (incluindo os dos emails de
        // recuperação de password) usam sempre o APP_URL e não o cabeçalho
        // Host do pedido, que um atacante pode falsificar.
        if (! $this->app->environment('local', 'testing')) {
            URL::forceRootUrl(config('app.url'));
        }
    }
}
