<?php

namespace App\Http\Requests;

use App\Support\Plataformas;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validação do formulário de nova plataforma.
 * Só administradores chegam aqui (middleware "admin" nas rotas).
 */
class PlataformaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:60', Rule::unique('plataformas', 'nome')],
            'familia' => ['required', 'string', Rule::in(array_keys(Plataformas::FAMILIAS))],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'nome.unique' => 'Já existe uma plataforma com este nome.',
            'familia.in' => 'Escolhe uma das famílias da lista.',
        ];
    }
}
