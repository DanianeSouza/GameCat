<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Validação da foto de perfil: imagem JPG, PNG ou WEBP até 2 MB. */
class AvatarRequest extends FormRequest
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
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /** @return array<string, string> Mensagens mais claras do que as genéricas. */
    public function messages(): array
    {
        return [
            'avatar.required' => 'Escolhe uma imagem.',
            'avatar.image' => 'O ficheiro tem de ser uma imagem.',
            'avatar.mimes' => 'A foto tem de ser JPG, PNG ou WEBP.',
            'avatar.max' => 'A foto não pode ter mais de 2 MB.',
        ];
    }
}
