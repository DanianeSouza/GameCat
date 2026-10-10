<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Middleware\BloquearContasSuspensas;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Autenticação da API REST.
 *
 * O login devolve um token pessoal (Sanctum) que deve ser enviado nos
 * pedidos seguintes no cabeçalho "Authorization: Bearer <token>".
 *
 * Regras de segurança (mesmas do login web):
 *  - limite de 5 tentativas por minuto (throttle "api-login", definido no
 *    AppServiceProvider);
 *  - o email tem de estar confirmado;
 *  - se a conta tiver 2FA ativo, é obrigatório enviar também o código da
 *    aplicação de autenticação ("code") ou um código de recuperação
 *    ("recovery_code").
 */
class AuthApiController extends Controller
{
    /**
     * Valida as credenciais (e o 2FA, se estiver ativo) e devolve um novo
     * token de acesso.
     */
    public function login(Request $request, TwoFactorAuthenticationProvider $doisFatores)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
            'code' => 'nullable|string',
            'recovery_code' => 'nullable|string',
        ]);

        $user = User::where('email', $request->email)->first();

        // Mensagem igual para "email não existe" e "password errada", para
        // não revelar que emails têm conta.
        // Hash fictício quando o email não existe: o tempo de resposta é igual
        if (! Hash::check($request->password, $user?->password ?? User::HASH_FICTICIO) || ! $user) {
            throw ValidationException::withMessages([
                'email' => ['As credenciais indicadas estão incorretas.'],
            ]);
        }

        if ($user->estaSuspenso()) {
            return response()->json(['message' => BloquearContasSuspensas::mensagem($user)], 403);
        }

        if (! $user->hasVerifiedEmail()) {
            return response()->json([
                'message' => 'Confirma o teu email antes de usar a API.',
            ], 403);
        }

        if ($user->hasEnabledTwoFactorAuthentication()) {
            $this->verificarSegundoFator($request, $user, $doisFatores);
        }

        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => $user->only(User::CAMPOS_API),
        ]);
    }

    /**
     * Confirma o segundo fator de uma conta com 2FA ativo: um código da
     * aplicação de autenticação ou um código de recuperação (que deixa de
     * ser válido depois de usado, tal como no login web).
     *
     * @throws ValidationException quando falta o código ou está errado
     */
    private function verificarSegundoFator(Request $request, User $user, TwoFactorAuthenticationProvider $doisFatores): void
    {
        if ($request->filled('code')) {
            $valido = $doisFatores->verify(decrypt($user->two_factor_secret), $request->code);

            if (! $valido) {
                throw ValidationException::withMessages(['code' => ['O código de autenticação está incorreto.']]);
            }

            return;
        }

        if ($request->filled('recovery_code')) {
            $codigo = collect($user->recoveryCodes())->first(
                fn ($codigoGuardado) => hash_equals($codigoGuardado, $request->recovery_code)
            );

            if (! $codigo) {
                throw ValidationException::withMessages(['recovery_code' => ['O código de recuperação está incorreto.']]);
            }

            $user->replaceRecoveryCode($codigo);

            return;
        }

        throw ValidationException::withMessages([
            'code' => ['Esta conta tem autenticação de dois fatores. Envia o código da aplicação (code) ou um código de recuperação (recovery_code).'],
        ]);
    }

    /**
     * Revoga o token usado no pedido atual.
     */
    public function logout(Request $request)
    {
        // Só um token pessoal (Bearer) pode ser revogado. Se o pedido vier
        // autenticado pela sessão do browser (TransientToken), não há token
        // para apagar; antes isto dava erro 500.
        $token = $request->user()->currentAccessToken();
        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        return response()->json(['message' => 'Sessão terminada.']);
    }

    /**
     * Dados do utilizador autenticado pelo token. Só devolve os campos de
     * User::CAMPOS_API (nunca a password nem os segredos do 2FA).
     */
    public function me(Request $request)
    {
        return response()->json($request->user()->only(User::CAMPOS_API));
    }
}
