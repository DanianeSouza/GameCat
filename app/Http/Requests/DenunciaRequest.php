<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Validação de uma denúncia: o motivo é opcional. */
class DenunciaRequest extends FormRequest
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
            'motivo' => ['nullable', 'string', 'max:255'],
        ];
    }
}
