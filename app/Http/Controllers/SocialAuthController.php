<?php

namespace App\Http\Controllers;

use App\Http\Middleware\BloquearContasSuspensas;
use App\Services\ContaService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;

/**
 * Login/registo através da conta Google (Laravel Socialite).
 *
 * Se já existir um utilizador com o mesmo email, entra nessa conta; senão
 * cria-se uma conta nova (ver ContaService::contaDaGoogle).
 */
class SocialAuthController extends Controller
{
    /** Envia o visitante para o ecrã de login da Google. */
    public function redirecionar()
    {
        // Com "state": a Socialite guarda um valor aleatório na sessão e só
        // aceita o regresso da Google que o traga de volta. Impede o login
        // CSRF (um atacante fazer a vítima entrar na conta Google DELE).
        // Se o state falhar (link pré-carregado, sessão expirada), o
        // callback volta ao login com uma mensagem, sem erro 500.
        return Socialite::driver('google')->redirect();
    }

    /**
     * A Google devolve o visitante para aqui: entra na conta com o mesmo
     * email ou cria uma conta nova.
     */
    public function callback(ContaService $contas)
    {
        // Se a pessoa cancelar na Google ou a resposta vier inválida, a
        // Socialite lança uma exceção: volta ao login com uma mensagem, sem erro 500.
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Throwable $erro) {
            // Só o tipo de erro: a mensagem pode trazer o código de autorização da Google
            Log::info('Login com a Google cancelado ou inválido.', ['erro' => $erro::class]);

            return redirect()->route('login')->with('message', 'Não foi possível entrar com a Google. Tenta novamente.');
        }

        // A Google indica se o email da conta foi verificado; só aceitamos
        // emails verificados, para ninguém entrar na conta de outra pessoa.
        // Se a resposta não trouxer essa informação, por segurança, recusa.
        $emailVerificado = (bool) ($googleUser->user['email_verified'] ?? $googleUser->user['verified_email'] ?? false);
        if (! $googleUser->getEmail() || ! $emailVerificado) {
            return redirect()->route('login')->with('message', 'A tua conta Google não tem um email verificado.');
        }

        $user = $contas->contaDaGoogle($googleUser->getEmail(), $googleUser->getName() ?: $googleUser->getNickname());

        // Conta suspensa pelo administrador: a Google não abre a porta
        if ($user->estaSuspenso()) {
            return redirect()->route('login')->withErrors(['email' => BloquearContasSuspensas::mensagem($user)]);
        }

        // Conta com 2FA: a Google não chega, pede também o código da app
        // (o mesmo ecrã do login normal, do Laravel Fortify).
        if ($user->hasEnabledTwoFactorAuthentication()) {
            session()->put(['login.id' => $user->getKey(), 'login.remember' => false]);

            return redirect()->route('two-factor.login');
        }

        Auth::login($user);
        session()->regenerate();

        return redirect()->route('dashboard');
    }
}
