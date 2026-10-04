<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validação da mudança de papel de um utilizador (área de administração). */
class AlterarPapelRequest extends FormRequest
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
            'user_type' => ['required', Rule::in(array_keys(User::ROTULOS_PAPEL))],
        ];
    }
}
