<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Validação de uma resposta a uma review. */
class RespostaRequest extends FormRequest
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
            'comentario' => ['required', 'string', 'max:500'],
        ];
    }
}
