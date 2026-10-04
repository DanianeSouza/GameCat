<?php

namespace App\Http\Controllers;

use App\Http\Requests\GaleriaRequest;
use App\Queries\JogosQuery;
use App\Services\GaleriaService;

/**
 * Galeria de imagens de um jogo (além da capa). Qualquer utilizador
 * autenticado pode alterá-la, como a edição do jogo; cada alteração
 * fica na auditoria (ver GaleriaService).
 */
class ImagemJogoController extends Controller
{
    public function __construct(private GaleriaService $galeria)
    {
    }

    /** Adiciona até 10 imagens à galeria (404 se o jogo não existir). */
    public function store(GaleriaRequest $request, int $jogoId, JogosQuery $jogos)
    {
        $this->galeria->adicionar($jogos->encontrar($jogoId), $request->file('imagens'));

        return back()->with('message', 'Imagens adicionadas à galeria!');
    }

    /** Remove uma imagem da galeria (404 se não existir). */
    public function destroy(int $id)
    {
        $this->galeria->remover($id);

        return back()->with('message', 'Imagem removida da galeria.');
    }
}
