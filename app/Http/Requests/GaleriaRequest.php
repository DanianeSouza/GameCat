<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validação do envio de imagens para a galeria de um jogo.
 * No máximo 10 imagens por envio, 2 MB cada (auditoria M3).
 */
class GaleriaRequest extends FormRequest
{
    public const MAX_IMAGENS = 10;

    /** Quem pode enviar o formulário já é decidido nas rotas (middleware). */
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'imagens' => ['required', 'array', 'max:' . self::MAX_IMAGENS],
            'imagens.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }
}
