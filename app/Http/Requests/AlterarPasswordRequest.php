<?php

namespace App\Http\Requests;

use App\Actions\Fortify\PasswordValidationRules;
use Illuminate\Foundation\Http\FormRequest;

/** Pedido de nova password no perfil: password atual + nova (repetida). */
class AlterarPasswordRequest extends FormRequest
{
    use PasswordValidationRules;

    /** Mantém os erros no mesmo "saco" que o formulário já usava. */
    protected $errorBag = 'updatePassword';

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string', 'current_password:web'],
            'password' => array_merge($this->passwordRules(), ['different:current_password']),
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'current_password.current_password' => 'A password atual não está correta.',
            'password.confirmed' => 'As duas passwords não são iguais.',
            'password.different' => 'A nova password tem de ser diferente da atual.',
        ];
    }
}
