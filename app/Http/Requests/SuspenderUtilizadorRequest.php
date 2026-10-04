<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Motivo da suspensão de uma conta (área de administração): fica na auditoria e é mostrado à pessoa. */
class SuspenderUtilizadorRequest extends FormRequest
{
    /** Quem pode suspender é decidido nas rotas (admin) e no Gate "gerir-utilizador". */
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['motivo' => ['required', 'string', 'min:5', 'max:255']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'motivo.required' => 'Escreve o motivo da suspensão (a pessoa vai vê-lo ao tentar entrar).',
            'motivo.min' => 'O motivo tem de ter pelo menos 5 letras.',
        ];
    }
}
