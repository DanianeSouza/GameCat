<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validação do formulário de estúdio (criar e editar).
 * Só administradores chegam aqui (middleware "admin" nas rotas).
 */
class EstudioRequest extends FormRequest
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
            'nome' => ['required', 'string', 'max:100'],
            'localizacao' => ['nullable', 'string', 'max:120'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /** @return array<string, mixed> Campos de texto, sem o ficheiro do logo. */
    public function dados(): array
    {
        return $this->safe()->except('logo');
    }
}
