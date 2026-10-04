<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Uma conta suspensa (ou apagada a pedido) não usa o site nem a API, mesmo
 * que tivesse uma sessão aberta ou um token criado antes da suspensão:
 * a sessão termina e a pessoa volta ao login com o motivo; na API o
 * pedido é recusado com 403.
 *
 * O login com password também recusa estas contas (FortifyServiceProvider);
 * isto apanha os outros caminhos (sessões antigas com o driver "file",
 * Google, passkeys, tokens).
 */
class BloquearContasSuspensas
{
    public function handle(Request $request, Closure $next, string $guarda = 'web'): Response
    {
        $user = $request->user($guarda === 'api' ? 'sanctum' : null);

        if ($user instanceof User && $user->estaSuspenso()) {
            if ($guarda === 'api') {
                $user->currentAccessToken()?->delete();

                return response()->json(['message' => self::mensagem($user)], 403);
            }

            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => self::mensagem($user)]);
        }

        return $next($request);
    }

    public static function mensagem(User $user): string
    {
        if ($user->anonimizado_em) {
            return 'Esta conta foi apagada.';
        }

        return 'A tua conta está suspensa' . ($user->motivo_suspensao ? ': ' . $user->motivo_suspensao : '') . '. Se achas que é um engano, contacta-nos.';
    }
}
