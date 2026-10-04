<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Confirmação da password atual antes de eliminar a conta. */
class EliminarContaRequest extends FormRequest
{
    /** Quem pode enviar o formulário já é decidido nas rotas (middleware). */
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'password' => ['required', 'string', 'current_password:web'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'password.current_password' => __('A password fornecida não corresponde à tua password atual.'),
        ];
    }
}
