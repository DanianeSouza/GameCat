<?php

namespace App\Http\Controllers;

use App\Http\Requests\EditoraRequest;
use App\Queries\EditorasQuery;
use App\Queries\JogosQuery;
use App\Services\EditoraService;
use Illuminate\Http\Request;

/**
 * Editoras (quem publica os jogos) e os jogos de cada uma.
 * Ver: público. Criar, editar e apagar: só administradores (rotas /admin).
 */
class EditoraController extends Controller
{
    public function __construct(private EditoraService $servico)
    {
    }

    public function index(Request $request, EditorasQuery $editoras)
    {
        return view('editoras.index', ['editoras' => $editoras->listar((is_string($request->query('search')) ? $request->query('search') : null))]);
    }

    public function show(int $id, EditorasQuery $editoras, JogosQuery $jogos)
    {
        return view('editoras.show', [
            'editora' => $editoras->encontrar($id),
            'jogos' => $jogos->listar(['editora' => $id], 24),
        ]);
    }

    /** (Admin) */
    public function create()
    {
        return view('editoras.create');
    }

    /** (Admin) */
    public function store(EditoraRequest $request)
    {
        $id = $this->servico->criar($request->validated('nome'));

        return redirect()->route('editoras.show', $id)->with('message', 'Editora criada com sucesso!');
    }

    /** (Admin) */
    public function edit(int $id, EditorasQuery $editoras)
    {
        return view('editoras.edit', ['editora' => $editoras->encontrar($id)]);
    }

    /** (Admin) */
    public function update(EditoraRequest $request, int $id)
    {
        $this->servico->atualizar($id, $request->validated('nome'));

        return redirect()->route('editoras.show', $id)->with('message', 'Editora atualizada com sucesso!');
    }

    /** (Admin) Os jogos não são apagados, só deixam de estar ligados à editora. */
    public function destroy(int $id)
    {
        $this->servico->apagar($id);

        return redirect()->route('editoras.index')->with('message', 'Editora apagada.');
    }
}
