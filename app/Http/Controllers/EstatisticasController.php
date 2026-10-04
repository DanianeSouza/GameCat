<?php

namespace App\Http\Controllers;

use App\Queries\EstatisticasQuery;

/** Gráficos do catálogo (géneros, anos, estúdios, reviews). Só com sessão iniciada. */
class EstatisticasController extends Controller
{
    public function index(EstatisticasQuery $estatisticas)
    {
        return view('estatisticas', $estatisticas->resumo());
    }
}
