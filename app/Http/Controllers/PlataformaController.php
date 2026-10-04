<?php

namespace App\Http\Controllers;

use App\Http\Requests\PlataformaRequest;
use App\Queries\JogosQuery;
use App\Queries\PlataformasQuery;
use App\Services\PlataformaService;
use App\Support\Plataformas;
use Illuminate\Http\Request;

/**
 * Secções por plataforma: Mobile (Android, iOS), PC e Consolas
 * (PlayStation, Xbox, Nintendo). (Público)
 */
class PlataformaController extends Controller
{
    /**
     * Todas as secções, com o número de jogos e capas de cada família.
     * Com ?search= (2+ letras) mostra as plataformas encontradas e só as
     * famílias que correspondem (pelo nome ou por terem uma dessas plataformas).
     */
    public function index(Request $request, PlataformasQuery $plataformas)
    {
        $familias = $plataformas->familias();
        $pesquisa = is_string($request->query('search')) ? trim($request->query('search')) : '';
        $encontradas = null;

        if (mb_strlen($pesquisa) >= JogosQuery::MIN_LETRAS_PESQUISA) {
            $encontradas = $plataformas->procurar($pesquisa);
            $familiasComResultado = $encontradas->pluck('familia')->unique();
            $familias = $familias->filter(fn ($familia) => $familiasComResultado->contains($familia->familia)
                || str_contains(mb_strtolower($familia->nome), mb_strtolower($pesquisa)));
        }

        return view('plataformas.index', ['familias' => $familias, 'encontradas' => $encontradas, 'pesquisa' => $pesquisa]);
    }

    /** Jogos de uma família (ex.: /plataformas/playstation), filtráveis por plataforma (PS5, PS4...). */
    public function show(Request $request, string $familia, PlataformasQuery $plataformas, JogosQuery $jogos)
    {
        abort_unless(Plataformas::existe($familia), 404);

        return view('plataformas.show', [
            'familia' => $familia,
            'nome' => Plataformas::nome($familia),
            'icone' => Plataformas::FAMILIAS[$familia]['icone'],
            'plataformas' => $plataformas->plataformasDaFamilia($familia),
            'jogos' => $jogos->listar([
                'familia' => $familia,
                'plataforma' => is_string($request->query('plataforma')) ? $request->query('plataforma') : null,
                'search' => is_string($request->query('search')) ? $request->query('search') : null,
            ], 24),
        ]);
    }

    /** (Admin) Formulário de nova plataforma. */
    public function create()
    {
        return view('plataformas.create', ['familias' => Plataformas::FAMILIAS]);
    }

    /** (Admin) Cria a plataforma; passa a aparecer nos filtros e no formulário de jogo. */
    public function store(PlataformaRequest $request, PlataformaService $servico)
    {
        $dados = $request->validated();
        $servico->criar($dados['nome'], $dados['familia']);

        return redirect()->route('plataformas.show', $dados['familia'])->with('message', 'Plataforma criada com sucesso!');
    }
}
