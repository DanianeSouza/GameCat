<?php

namespace App\Actions\Fortify;

use App\Models\User;
use App\Services\PasswordService;
use App\Services\SessoesService;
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

    public function __construct(private SessoesService $sessoes, private PasswordService $passwords)
    {
    }

    /**
     * Valida e grava a nova password; a conta sai de todos os sítios onde estava aberta.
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

        // Quem tinha a conta aberta (browser, "lembrar-me", API) sai, e um
        // pedido de mudança de password que estivesse pendente deixa de valer
        $this->sessoes->terminar($user->id);
        $this->passwords->anularPedido($user->id);
    }
}
