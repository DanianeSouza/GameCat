<?php

namespace App\Http\Controllers;

use App\Queries\AuditoriaQuery;

/**
 * Registo de auditoria (Admin): quem fez que ação administrativa ou de
 * moderação, e quando.
 */
class AuditoriaController extends Controller
{
    /** Lista paginada, as ações mais recentes primeiro. */
    public function index(AuditoriaQuery $auditoria)
    {
        return view('admin.auditoria.index', ['registos' => $auditoria->listar()]);
    }
}
