<?php

namespace App\Actions\Fortify;

use App\Models\User;
use App\Services\PasswordService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\ResetsUserPasswords;

/**
 * Nova password no fluxo "Esqueci-me da password" (link enviado por email).
 */
class ResetUserPassword implements ResetsUserPasswords
{
    use PasswordValidationRules;

    /**
     * Valida e define a nova password no fluxo "esqueci-me da password"; termina também os tokens da API.
     *
     * @param  array<string, string>  $input
     *
     * @throws ValidationException
     */
    public function reset(User $user, array $input): void
    {
        Validator::make($input, [
            'password' => $this->passwordRules(),
        ])->validate();

        $user->forceFill([
            'password' => Hash::make($input['password']),
        ])->save();

        // Mudar a password termina todas as sessões da API: os tokens
        // antigos deixam de funcionar (auditoria M6)
        $user->tokens()->delete();

        // E também as sessões web abertas noutros browsers e um pedido de
        // mudança de password que estivesse pendente
        PasswordService::terminarOutrasSessoes($user);
        DB::table('pedidos_password')->where('user_id', $user->id)->delete();
    }
}
