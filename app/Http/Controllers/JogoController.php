<?php

namespace App\Http\Controllers;

use App\Services\PesquisasRecentesService;
use App\Http\Requests\JogoRequest;
use App\Queries\EstudiosQuery;
use App\Queries\JogosQuery;
use App\Services\JogoService;
use App\Support\EstudiosCache;
use App\Support\ExportadorCsv;
use App\Support\PesquisasRecentes;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Páginas de jogos: catálogo, ficha, comparação, formulários e CSV.
 *
 * Acesso (routes/web.php): listas e ficha são públicas; comparar é para
 * quem tem sessão; criar, editar, apagar e exportar são só de administrador.
 *
 * Este controller só liga as peças: a validação está em JogoRequest, as
 * consultas em JogosQuery e as alterações em JogoService.
 */
class JogoController extends Controller
{
    public function __construct(
        private JogosQuery $jogos,
        private EstudiosQuery $estudios,
        private JogoService $servico,
    ) {
    }

    /** Catálogo em capas, com pesquisa (mín. 2 letras) e filtros combináveis. (Público) */
    public function index(Request $request, PesquisasRecentesService $historico)
    {
        // 24 por página (divide bem por 2, 3 e 4 colunas)
        $jogos = $this->jogos->listar(
            // Só valores simples: "?ordem[]=x" seria um array e dava erro 500
            array_filter($request->only('search', 'genero', 'pegi', 'estudio_id', 'familia', 'plataforma', 'editora', 'loja', 'ordem'), 'is_scalar'),
            24,
        );

        // Com sessão iniciada, a pesquisa fica no histórico do utilizador
        $termo = is_string($request->query('search')) ? trim($request->query('search')) : '';
        if ($request->user() && mb_strlen($termo) >= JogosQuery::MIN_LETRAS_PESQUISA && (int) $request->query('page', 1) === 1) {
            $historico->guardar($request->user()->id, $termo);
        }

        return view('jogos.all', [
            'jogos' => $jogos,
            'pesquisasRecentes' => $request->user() ? PesquisasRecentes::listar($request->user()->id) : [],
            ...$this->jogos->opcoesFiltro(),
            'estudiosFiltro' => EstudiosCache::obter(),
        ]);
    }

    /** CSV com todos os jogos, sem filtros. (Admin) */
    public function exportarCsv()
    {
        return ExportadorCsv::descarregar(
            'jogos.csv',
            ['ID', 'Nome', 'Estúdio', 'Género', 'Plataforma', 'PEGI', 'Data de Lançamento'],
            $this->jogos->linhasCsv()
        );
    }

    /** Até 4 jogos lado a lado (escolhidos nas capas do catálogo). (Só com sessão) */
    public function comparar(Request $request)
    {
        $jogosComparar = $this->jogos->paraComparar((array) $request->query('ids', []));

        return view('jogos.comparar', compact('jogosComparar'));
    }

    /** Jogos de um estúdio. (Público) */
    public function porEstudio(int $id)
    {
        return view('jogos.index', [
            'estudio' => $this->estudios->encontrar($id),
            'jogos' => $this->jogos->doEstudio($id),
        ]);
    }

    /** Ficha do jogo com galeria, reviews e respostas. (Público) */
    public function show(int $id)
    {
        $ficha = $this->jogos->ficha($id, Auth::id());

        // Visitantes sem sessão veem as reviews, mas não quem as escreveu
        if (Auth::guest()) {
            $anonimizar = function (object $item) {
                $item->username = 'Membro da comunidade';
                $item->user_avatar = null;

                return $item;
            };
            $ficha['reviews'] = $ficha['reviews']->map($anonimizar);
            $ficha['respostas'] = $ficha['respostas']->map(fn ($grupo) => $grupo->map($anonimizar));
        }

        return view('jogos.show', $ficha);
    }

    /** Formulário de novo jogo; pode vir com o estúdio já escolhido. (Admin) */
    public function create(Request $request)
    {
        return view('jogos.create', [
            'estudios' => EstudiosCache::obter(),
            'plataformasPorFamilia' => $this->jogos->plataformasPorFamilia(),
            'estudioSelecionado' => $request->integer('estudio_id') ?: null,
        ]);
    }

    /** Grava o novo jogo e avisa os seguidores do estúdio. (Admin) */
    public function store(JogoRequest $request)
    {
        $this->servico->criar($request->dados(), $request->file('capa'));

        return redirect()->route('jogos.porEstudio', $request->integer('estudio_id'))->with('message', 'Jogo criado com sucesso!');
    }

    /** Formulário de edição. (Admin) */
    public function edit(int $id)
    {
        return view('jogos.edit', [
            'jogo' => $this->jogos->encontrar($id),
            'estudios' => EstudiosCache::obter(),
            'plataformasPorFamilia' => $this->jogos->plataformasPorFamilia(),
        ]);
    }

    /**
     * Grava a edição e volta à lista do estúdio NOVO (se a edição mudou o
     * estúdio, o jogo já não aparece no antigo — auditoria B11).
     */
    public function update(JogoRequest $request, int $id)
    {
        $this->servico->atualizar($id, $request->dados(), $request->file('capa'));

        return redirect()->route('jogos.porEstudio', $request->integer('estudio_id'))->with('message', 'Jogo atualizado com sucesso!');
    }

    /** Apaga o jogo e os ficheiros dele. (Admin) */
    public function destroy(int $id)
    {
        $jogo = $this->servico->apagar($id);

        return redirect()->route('jogos.porEstudio', $jogo->estudio_id)->with('message', 'Jogo apagado!');
    }
}
