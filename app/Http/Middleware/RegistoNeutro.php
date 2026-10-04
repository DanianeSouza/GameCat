<?php

namespace App\Http\Middleware;

use App\Actions\Fortify\CreateNewUser;
use App\Models\User;
use App\Notifications\TentativaRegistoNotification;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Registo sem revelar que emails já têm conta.
 *
 * Antes, "Já existe uma conta com este email." deixava qualquer pessoa
 * descobrir se alguém estava registado. Agora, se o resto do formulário
 * estiver certo e o email já existir: não se cria nada, o dono do email
 * recebe um aviso por email e quem preencheu vê a mesma mensagem de
 * "Enviámos um link para o teu email" que uma conta nova vê.
 *
 * Os outros erros do formulário (password fraca, Termos por aceitar...)
 * aparecem como sempre, e são verificados ANTES do email: senão a diferença
 * entre "erro" e "enviámos" voltava a denunciar o email.
 */
class RegistoNeutro
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('post') || ! $request->routeIs('register.store')) {
            return $next($request);
        }

        $email = Str::lower(trim((string) $request->input('email')));
        $existente = $email !== '' ? User::whereRaw('lower(email) = ?', [$email])->first() : null;
        if (! $existente) {
            return $next($request);
        }

        // Formulário com erros: o Fortify mostra-os como mostraria a qualquer email
        if (app(CreateNewUser::class)->validador($request->all())->fails()) {
            return $next($request);
        }

        // No máximo um aviso por hora para o mesmo email (ninguém o enche de emails)
        RateLimiter::attempt('aviso-registo|' . $email, 1, fn () => $existente->notify(new TentativaRegistoNotification()), 3600);

        return redirect()->route('registo.enviado');
    }
}
