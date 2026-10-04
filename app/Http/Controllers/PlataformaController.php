<?php

namespace App\Http\Controllers;

use App\Queries\JogosQuery;
use App\Queries\PlataformasQuery;
use App\Support\Plataformas;
use Illuminate\Http\Request;

/**
 * Secções por plataforma: Mobile (Android, iOS), PC e Consolas
 * (PlayStation, Xbox, Nintendo). (Público)
 */
class PlataformaController extends Controller
{
    /** Todas as secções, com o número de jogos e capas de cada família. */
    public function index(PlataformasQuery $plataformas)
    {
        return view('plataformas.index', ['familias' => $plataformas->familias()]);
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
            'jogos' => $jogos->listar(['familia' => $familia, 'plataforma' => is_string($request->query('plataforma')) ? $request->query('plataforma') : null], 24),
        ]);
    }
}
