<?php

namespace App\Http\Controllers;

use App\Http\Requests\AlterarPapelRequest;
use App\Models\User;
use App\Queries\PerfilQuery;
use App\Services\ContaService;
use App\Support\ExportadorCsv;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Utilizadores: gestão na área de administração (lista, CSV, papéis) e o
 * perfil público de cada um.
 *
 * Na lista de administração o email aparece parcialmente escondido
 * (App\Support\Mascara); o CSV, só para administração, leva o completo.
 */
class UserController extends Controller
{
    /** Lista de utilizadores com o papel de cada um. (Admin) */
    public function index()
    {
        $users = DB::table('users')->select('id', 'name', 'email', 'avatar', 'user_type')->orderBy('name')->get();

        return view('admin.users.index', compact('users'));
    }

    /** CSV com todos os utilizadores. (Admin) */
    public function exportarCsv()
    {
        $linhas = DB::table('users')
            ->select('id', 'name', 'email', 'user_type', 'created_at')
            ->orderBy('name')
            ->cursor()
            ->map(fn ($u) => [$u->id, $u->name, $u->email, User::ROTULOS_PAPEL[$u->user_type] ?? 'Normal', $u->created_at]);

        return ExportadorCsv::descarregar('utilizadores.csv', ['ID', 'Nome', 'Email', 'Papel', 'Registado em'], $linhas);
    }

    /**
     * Muda o papel de um utilizador. Um admin não muda o próprio papel
     * (Gate "alterar-papel"), para não ficar sem administradores por engano. (Admin)
     */
    public function updateRole(AlterarPapelRequest $request, int $id, ContaService $contas)
    {
        if (Gate::denies('alterar-papel', $id)) {
            return back()->with('message', 'Não podes alterar o teu próprio papel.');
        }

        $alterado = $contas->alterarPapel($id, (int) $request->validated('user_type'));

        return back()->with('message', $alterado ? 'Papel atualizado com sucesso!' : 'Esse utilizador já não existe.');
    }

    /** Perfil público: foto, estatísticas, conquistas, seguidores e reviews. (Público) */
    public function perfilPublico(int $id, PerfilQuery $perfis)
    {
        return view('users.perfil', $perfis->publico($id, Auth::id()));
    }
}
