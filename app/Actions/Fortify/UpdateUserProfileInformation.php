<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\UpdatesUserProfileInformation;

/**
 * Alteração do nome na página "O Meu Perfil".
 *
 * O email NÃO pode ser alterado: é a identidade da conta (login, recuperação
 * da password, confirmações). Mesmo que alguém envie o campo "email" à mão,
 * é ignorado.
 */
class UpdateUserProfileInformation implements UpdatesUserProfileInformation
{
    /**
     * @param  array<string, string>  $input
     *
     * @throws ValidationException
     */
    public function update(User $user, array $input): void
    {
        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
        ])->validateWithBag('updateProfileInformation');

        $user->forceFill(['name' => $input['name']])->save();
    }
}
