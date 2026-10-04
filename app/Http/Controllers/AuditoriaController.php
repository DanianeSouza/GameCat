<?php

namespace App\Http\Controllers;

use App\Support\Auditoria;

/**
 * Registo de auditoria (Admin): quem fez que ação administrativa ou de
 * moderação, e quando. As linhas são gravadas por Auditoria::registar().
 */
class AuditoriaController extends Controller
{
    /** Lista paginada, as ações mais recentes primeiro. */
    public function index()
    {
        return view('admin.auditoria.index', ['registos' => Auditoria::listar()]);
    }
}
