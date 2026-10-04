<?php

namespace App\Actions\Fortify;

use Illuminate\Contracts\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Regras de password partilhadas pelo registo, alteração e recuperação.
 * O mínimo exigido (8 caracteres, letras e números) está em
 * Password::defaults(), no AppServiceProvider.
 */
trait PasswordValidationRules
{
    /**
     * Regras de validação da password (as regras mínimas vêm de Password::defaults() no AppServiceProvider).
     *
     * @return array<int, Rule|array<mixed>|string>
     */
    protected function passwordRules(): array
    {
        return ['required', 'string', Password::default(), 'confirmed'];
    }
}
