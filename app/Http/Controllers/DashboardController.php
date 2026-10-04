<?php

namespace App\Http\Controllers;

use App\Queries\DashboardQuery;
use Illuminate\Support\Facades\Auth;

/**
 * Painel pessoal (/dashboard).
 *
 * Todos veem as próprias reviews e favoritos; administradores veem
 * também as estatísticas globais (calculadas em DashboardQuery).
 */
class DashboardController extends Controller
{
    /** Painel com os dados do utilizador e, para admins, as estatísticas globais. */
    public function index(DashboardQuery $dashboard)
    {
        $utilizador = Auth::user();

        $estatisticas = $utilizador->isAdmin()
            ? $dashboard->estatisticasAdmin()
            : DashboardQuery::estatisticasVazias();

        return view('dashboard.home', [
            ...$dashboard->doUtilizador($utilizador->id),
            ...$estatisticas,
        ]);
    }
}
