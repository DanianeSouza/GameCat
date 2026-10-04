<?php

namespace App\Http\Controllers;

use App\Http\Requests\AlterarPapelRequest;
use App\Http\Requests\SuspenderUtilizadorRequest;
use App\Models\User;
use App\Queries\PerfilQuery;
use App\Services\ContaService;
use App\Services\GestaoUtilizadoresService;
use App\Support\ExportadorCsv;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Utilizadores: gestão na área de administração (lista, CSV, papéis,
 * suspender, link de password, 2FA, apagar a pedido) e o perfil público.
 * Criar contas ou editar o nome/email/password de outra pessoa não existe
 * de propósito (ver GestaoUtilizadoresService).
 *
 * Na lista de administração o email aparece parcialmente escondido
 * (App\Support\Mascara); o CSV, só para administração, leva o completo.
 */
class UserController extends Controller
{
    /** Lista de utilizadores com o papel de cada um. (Admin) */
    public function index()
    {
        $users = DB::table('users')
            ->select('id', 'name', 'email', 'avatar', 'user_type', 'suspenso_em', 'motivo_suspensao', 'anonimizado_em', 'two_factor_confirmed_at')
            ->orderByRaw('anonimizado_em is not null') // as contas apagadas vão para o fim
            ->orderBy('name')
            ->get();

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

    /** Suspende a conta, com motivo: deixa de entrar e perde as sessões abertas. (Admin) */
    public function suspender(SuspenderUtilizadorRequest $request, int $id, GestaoUtilizadoresService $gestao)
    {
        Gate::authorize('gerir-utilizador', $this->alvo($id));
        $gestao->suspender($id, $request->validated('motivo'));

        return back()->with('message', 'Conta suspensa.');
    }

    /** (Admin) */
    public function reativar(int $id, GestaoUtilizadoresService $gestao)
    {
        Gate::authorize('gerir-utilizador', $this->alvo($id));
        $gestao->reativar($id);

        return back()->with('message', 'Conta reativada.');
    }

    /** Envia o email de "Repor password": o admin nunca vê nem escolhe a password. (Admin) */
    public function enviarLinkPassword(int $id, GestaoUtilizadoresService $gestao)
    {
        Gate::authorize('gerir-utilizador', $this->alvo($id));

        return back()->with('message', $gestao->enviarLinkPassword($id)
            ? 'Link para repor a password enviado por email.'
            : 'Já foi enviado um link há pouco. Espera um minuto e tenta outra vez.');
    }

    /** Para quem perdeu o telemóvel com a app de autenticação. (Admin) */
    public function desativarDoisFatores(int $id, GestaoUtilizadoresService $gestao)
    {
        Gate::authorize('gerir-utilizador', $this->alvo($id));
        $gestao->desativarDoisFatores($id);

        return back()->with('message', 'Autenticação de dois fatores desativada. A pessoa pode voltar a ativá-la no perfil.');
    }

    /** Apaga a conta a pedido da pessoa (RGPD): sai tudo o que é pessoal, as reviews ficam sem autor. (Admin) */
    public function anonimizar(int $id, GestaoUtilizadoresService $gestao)
    {
        Gate::authorize('gerir-utilizador', $this->alvo($id));
        $gestao->anonimizar($id);

        return back()->with('message', 'Conta apagada. As reviews ficam como "Utilizador removido".');
    }

    /** O utilizador alvo (404 se não existir), para o Gate decidir. */
    private function alvo(int $id): object
    {
        return DB::table('users')->where('id', $id)->select('id', 'user_type')->first() ?? abort(404);
    }

    /** Perfil público: foto, estatísticas, conquistas, seguidores e reviews. (Público) */
    public function perfilPublico(int $id, PerfilQuery $perfis)
    {
        // Uma conta apagada a pedido já não tem perfil
        abort_if(DB::table('users')->where('id', $id)->whereNotNull('anonimizado_em')->exists(), 404);

        return view('users.perfil', $perfis->publico($id, Auth::id()));
    }
}
