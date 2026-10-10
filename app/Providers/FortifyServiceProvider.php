<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Http\Middleware\BloquearContasSuspensas;
use App\Http\Responses\EmailVerificadoResponse;
use App\Http\Responses\PedidoLinkPasswordNeutro;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\VerifyEmailResponse;
use Laravel\Fortify\Fortify;

/**
 * Liga o Laravel Fortify (login, registo, 2FA, passkeys) às classes do
 * projeto em app/Actions/Fortify e define os limites de tentativas.
 */
class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Registo de serviços no contentor.
     */
    public function register(): void
    {
        // "Esqueci-me da password" responde sempre igual (não revela se o
        // email tem conta): ver PedidoLinkPasswordNeutro
        $this->app->bind(
            FailedPasswordResetLinkRequestResponse::class,
            fn ($app, array $parametros) => new PedidoLinkPasswordNeutro($parametros['status'] ?? ''),
        );

        // Link do email de confirmação: página própria que trata dos separadores
        $this->app->singleton(VerifyEmailResponse::class, EmailVerificadoResponse::class);
    }

    /**
     * Configuração feita no arranque de cada pedido.
     */
    public function boot(): void
    {
        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::redirectUserForTwoFactorAuthenticationUsing(RedirectIfTwoFactorAuthenticatable::class);

        // Login com email e password (igual ao do Fortify), mas uma conta suspensa
        // pelo administrador não entra: vê o motivo. Só depois de a password estar
        // certa, para não revelar a quem não sabe a password que a conta existe.
        Fortify::authenticateUsing(function (Request $request) {
            $user = User::where('email', $request->input(Fortify::username()))->first();
            // Sem conta, compara na mesma com um hash qualquer: a resposta demora o
            // mesmo tempo e não denuncia que emails têm conta
            if (! Hash::check((string) $request->input('password'), $user?->password ?? User::HASH_FICTICIO) || ! $user) {
                return null;
            }
            if ($user->estaSuspenso()) {
                throw ValidationException::withMessages([Fortify::username() => BloquearContasSuspensas::mensagem($user)]);
            }

            return $user;
        });

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())) . '|' . $request->ip());

            // 5 por minuto para o mesmo email; e 30 por minuto por IP, para um só
            // computador não experimentar uma password contra milhares de emails
            return [Limit::perMinute(5)->by($throttleKey), Limit::perMinute(30)->by('ip|' . $request->ip())];
        });

        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        RateLimiter::for('passkeys', function (Request $request) {
            $credentialId = $request->input('credential.id');
            return Limit::perMinute(10)->by(($credentialId ?: $request->session()->getId()) . '|' . $request->ip());
        });

        Fortify::loginView(fn() => view('auth.login'));
        Fortify::registerView(fn() => view('auth.register'));
        Fortify::requestPasswordResetLinkView(fn() => view('auth.forgot-password'));
        Fortify::resetPasswordView(fn(Request $request) => view('auth.reset-password', ['request' => $request]));
        Fortify::verifyEmailView(fn() => view('auth.verify-email'));

        // Vistas necessárias para o 2FA (confirmação de password antes de
        // ativar/desativar, e o desafio de código no login) e para a
        // confirmação de password exigida antes de gerir passkeys.
        Fortify::confirmPasswordView(fn() => view('auth.confirm-password'));
        Fortify::twoFactorChallengeView(fn() => view('auth.two-factor-challenge'));
    }
}
