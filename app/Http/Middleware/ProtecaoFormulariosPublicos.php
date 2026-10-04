<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Proteção contra bots nos formulários que qualquer pessoa pode enviar
 * sem sessão iniciada (registo e "esqueci-me da password"):
 *
 *  1. Limite por IP: 5 envios por minuto e 20 por hora. Trava ataques de
 *     força bruta e "inundação" de contas falsas ou emails de recuperação.
 *  2. Só no registo:
 *     - campo-armadilha "website", escondido das pessoas; um bot que
 *       preenche todos os campos denuncia-se;
 *     - tempo mínimo: o formulário traz a hora em que foi aberto (cifrada,
 *       não dá para falsificar); enviado em menos de 3 s é um bot.
 *
 * As rotas são do Laravel Fortify (não estão em routes/web.php), por isso
 * este middleware corre em todos os pedidos web e só atua nestas duas.
 * A mensagem de erro é genérica de propósito: não explica ao bot o que falhou.
 */
class ProtecaoFormulariosPublicos
{
    private const ROTAS = ['register.store', 'password.email'];

    public const CAMPO_ARMADILHA = 'website';

    public const CAMPO_TEMPO = 'formulario_inicio';

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('post') || ! $request->routeIs(...self::ROTAS)) {
            return $next($request);
        }

        $this->limitarPorIp($request);

        if ($request->routeIs('register.store') && $this->pareceBot($request)) {
            throw ValidationException::withMessages([
                'email' => 'Não foi possível criar a conta. Recarrega a página e tenta outra vez.',
            ]);
        }

        return $next($request);
    }

    /** Valor do campo escondido com a hora a que o formulário foi aberto (usado na vista). */
    public static function marcaTempo(): string
    {
        return Crypt::encryptString((string) now()->timestamp);
    }

    private function limitarPorIp(Request $request): void
    {
        foreach (['minuto' => [5, 60], 'hora' => [20, 3600]] as $janela => [$maximo, $segundos]) {
            $chave = "formularios-publicos:{$janela}:" . $request->ip();
            if (RateLimiter::tooManyAttempts($chave, $maximo)) {
                abort(429, 'Demasiados pedidos. Espera um pouco e tenta outra vez.');
            }
            RateLimiter::hit($chave, $segundos);
        }
    }

    private function pareceBot(Request $request): bool
    {
        if (filled($request->input(self::CAMPO_ARMADILHA))) {
            return true;
        }

        try {
            $aberto = (int) Crypt::decryptString((string) $request->input(self::CAMPO_TEMPO));
        } catch (DecryptException) {
            return true; // campo em falta ou adulterado
        }

        $segundos = now()->timestamp - $aberto;

        return $segundos < config('seguranca.registo_segundos_minimos')
            || $segundos > config('seguranca.registo_horas_maximas') * 3600;
    }
}
