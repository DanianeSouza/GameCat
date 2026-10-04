<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validação do formulário de editora (criar e editar).
 * Só administradores chegam aqui (middleware "admin" nas rotas).
 */
class EditoraRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Duas editoras com o mesmo nome confundiam os filtros do catálogo
            'nome' => ['required', 'string', 'max:100', Rule::unique('editoras', 'nome')->ignore($this->route('id'))],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['nome.unique' => 'Já existe uma editora com este nome.'];
    }
}
