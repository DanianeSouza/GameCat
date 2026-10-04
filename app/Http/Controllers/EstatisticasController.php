<?php

namespace App\Http\Controllers;

use App\Queries\EstatisticasQuery;

/** Página pública com gráficos do catálogo (géneros, anos, estúdios, reviews). */
class EstatisticasController extends Controller
{
    public function index(EstatisticasQuery $estatisticas)
    {
        return view('estatisticas', $estatisticas->resumo());
    }
}
