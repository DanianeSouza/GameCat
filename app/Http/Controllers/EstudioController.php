<?php

namespace App\Http\Controllers;

use App\Http\Requests\EstudioRequest;
use App\Queries\EstudiosQuery;
use App\Services\EstudioService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Páginas de estúdios.
 *
 * A lista é pública; criar, editar e apagar são só de administrador
 * (grupo "admin" em routes/web.php). Validação em EstudioRequest,
 * consultas em EstudiosQuery, alterações em EstudioService.
 */
class EstudioController extends Controller
{
    public function __construct(
        private EstudiosQuery $estudios,
        private EstudioService $servico,
    ) {
    }

    /** Lista com contagem de jogos e pesquisa; marca os estúdios que já segues. (Público) */
    public function index(Request $request)
    {
        return view('estudios.index', [
            'estudios' => $this->estudios->listar((is_string($request->query('search')) ? $request->query('search') : null)),
            'seguidos' => $this->estudios->seguidosPor(Auth::id()),
        ]);
    }

    /** Formulário de novo estúdio. (Admin) */
    public function create()
    {
        return view('estudios.create');
    }

    /** Grava o novo estúdio. (Admin) */
    public function store(EstudioRequest $request)
    {
        $this->servico->criar($request->dados(), $request->file('logo'));

        return redirect()->route('estudios.index')->with('message', 'Estúdio criado com sucesso!');
    }

    /** Formulário de edição. (Admin) */
    public function edit(int $id)
    {
        return view('estudios.edit', ['estudio' => $this->estudios->encontrar($id)]);
    }

    /** Grava a edição (sem logo novo, mantém o atual). (Admin) */
    public function update(EstudioRequest $request, int $id)
    {
        $this->servico->atualizar($id, $request->dados(), $request->file('logo'));

        return redirect()->route('estudios.index')->with('message', 'Estúdio atualizado com sucesso!');
    }

    /**
     * Apaga o estúdio com os jogos e ficheiros. Se já tinha sido apagado
     * por outra pessoa, diz isso em vez de mostrar uma falsa mensagem de sucesso. (Admin)
     */
    public function destroy(int $id)
    {
        $mensagem = $this->servico->apagar($id) ? 'Estúdio apagado!' : 'Esse estúdio já não existia.';

        return redirect()->route('estudios.index')->with('message', $mensagem);
    }
}
