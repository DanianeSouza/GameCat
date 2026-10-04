<?php

namespace App\Http\Requests;

use App\Models\Jogo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validação do formulário de jogo, partilhada por criar (store) e editar
 * (update) — antes as mesmas regras estavam repetidas nos dois métodos.
 *
 * Quem pode usar o formulário é decidido nas rotas (middleware), por isso
 * authorize() devolve sempre true.
 */
class JogoRequest extends FormRequest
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
            'nome' => ['required', 'string', 'max:150'],
            'descricao' => ['nullable', 'string', 'max:2000'],
            'data_lancamento' => ['required', 'date_format:Y-m-d'],
            'estudio_id' => ['required', 'integer', 'exists:estudios,id'],
            'genero' => ['nullable', 'string', 'max:100'],
            'pegi' => ['nullable', Rule::in(Jogo::PEGIS)],
            // Ex.: "Jogo do Ano · The Game Awards 2023" (aparece na secção "Premiados" do início)
            'premios' => ['nullable', 'string', 'max:200'],
            // Várias plataformas por jogo (caixas no formulário); só ids que existem
            'plataformas' => ['nullable', 'array'],
            'plataformas.*' => ['integer', 'distinct', 'exists:plataformas,id'],
            'capa' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /**
     * Só os campos de texto, prontos a gravar (a capa é tratada à parte,
     * porque é um ficheiro).
     *
     * @return array<string, mixed>
     */
    public function dados(): array
    {
        return $this->safe()->except('capa');
    }
}
