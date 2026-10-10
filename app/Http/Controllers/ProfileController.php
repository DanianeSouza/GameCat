<?php

namespace App\Http\Controllers;

use App\Http\Requests\AlterarPasswordRequest;
use App\Http\Requests\AvatarRequest;
use App\Http\Requests\EliminarContaRequest;
use App\Queries\PerfilQuery;
use App\Services\ContaService;
use App\Services\PasswordService;
use App\Support\Avatares;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * Página "O Meu Perfil" do utilizador autenticado.
 *
 * O nome e o 2FA são tratados pelo Laravel Fortify (ver app/Actions/Fortify);
 * o email não se pode mudar. Aqui ficam a foto de perfil, a mudança de
 * password confirmada por email, a eliminação da conta e o passo antes de
 * "Confirmar password".
 */
class ProfileController extends Controller
{
    public function __construct(private ContaService $contas)
    {
    }

    /** Página do perfil, com as passkeys registadas (secção Segurança). */
    public function edit(PerfilQuery $perfis, PasswordService $passwords)
    {
        return view('profile.edit', [
            'user' => Auth::user(),
            'passkeys' => $perfis->passkeys(Auth::id()),
            'passwordPendente' => $passwords->temPedidoPendente(Auth::user()),
        ]);
    }

    /** Passo 1: guarda a nova password como pendente e envia o email de confirmação. */
    public function pedirNovaPassword(AlterarPasswordRequest $request, PasswordService $passwords)
    {
        if (! $passwords->pedir($request->user(), $request->validated('password'))) {
            return redirect()->to(route('profile.edit') . '#alterar-password')
                ->with('aviso', 'Não foi possível enviar o email de confirmação. Tenta novamente daqui a pouco.');
        }

        return redirect()->to(route('profile.edit') . '#alterar-password')
            ->with('message', 'Enviámos um email para ' . $request->user()->email . '. Abre o link para confirmar a nova password.');
    }

    /**
     * Passo 2a: o link do email abre uma página com o botão "Confirmar".
     * Não muda nada: os filtros de email e antivírus abrem os links
     * sozinhos para os analisar, e isso não pode trocar a password.
     */
    public function mostrarConfirmacaoPassword(string $codigo)
    {
        abort_unless(strlen($codigo) <= 100, 404);

        return view('auth.confirmar-nova-password', ['codigo' => $codigo]);
    }

    /** Passo 2b: o botão da página. Funciona mesmo sem sessão iniciada (ex.: noutro dispositivo). */
    public function confirmarNovaPassword(Request $request, string $codigo, PasswordService $passwords)
    {
        if (! $passwords->confirmar($codigo, Auth::id(), $request->hasSession() ? $request->session()->getId() : null)) {
            return redirect()->route(Auth::check() ? 'profile.edit' : 'login')
                ->with('aviso', 'Este link já foi usado ou expirou. Pede uma nova password no teu perfil.');
        }

        return redirect()->route(Auth::check() ? 'profile.edit' : 'login')
            ->with('message', 'Password alterada. A partir de agora entra com a nova password.');
    }

    /**
     * Antes do ecrã "Confirmar password" do Fortify (ativar 2FA, gerir
     * passkeys): guarda a página onde o utilizador estava para voltar lá.
     *
     * Só aceita páginas do próprio site: o endereço vem do cabeçalho
     * Referer, que um atacante controla (evita um redirecionamento aberto).
     */
    public function confirmarPassword(Request $request)
    {
        $anterior = url()->previous();
        $mesmoSite = parse_url($anterior, PHP_URL_HOST) === $request->getHost();

        $request->session()->put('url.intended', $mesmoSite ? $anterior : route('profile.edit'));

        return redirect()->route('password.confirm');
    }

    /** Guarda a nova foto de perfil (a anterior é apagada do disco). */
    public function atualizarAvatar(AvatarRequest $request)
    {
        $this->contas->trocarAvatar(Auth::id(), $request->file('avatar'));

        return back()->with('message', 'Foto de perfil atualizada.');
    }

    /** Escolhe um dos avatares predefinidos (animais e gaming). */
    public function escolherAvatar(Request $request)
    {
        $dados = $request->validate([
            'avatar_predefinido' => ['required', 'string', Rule::in(array_keys(Avatares::LISTA))],
        ], ['avatar_predefinido.*' => 'Escolhe um dos avatares da lista.']);

        $this->contas->escolherAvatarPredefinido(Auth::id(), $dados['avatar_predefinido']);

        return redirect()->to(route('profile.edit'))->with('message', 'Avatar atualizado.');
    }

    /** Remove a foto de perfil (volta a mostrar a inicial do nome). */
    public function removerAvatar()
    {
        $this->contas->removerAvatar(Auth::id());

        return back()->with('message', 'Foto de perfil removida.');
    }

    /** Elimina a conta depois de confirmar a password atual, e termina a sessão. */
    /**
     * Descarrega todos os dados pessoais em JSON (RGPD: direito de acesso
     * e portabilidade). Limitado a 5 pedidos por minuto (routes/web.php).
     */
    public function exportarDados()
    {
        $nome = 'gamecat-os-meus-dados-' . now()->format('Y-m-d') . '.json';

        return response()->json(
            $this->contas->dadosPessoais(Auth::user()),
            200,
            ['Content-Disposition' => "attachment; filename=\"{$nome}\"", 'Cache-Control' => 'no-store'],
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
        );
    }

    public function destroy(EliminarContaRequest $request)
    {
        $user = Auth::user();

        Auth::logout();
        $this->contas->eliminar($user);

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('message', 'A tua conta foi eliminada com sucesso.');
    }
}
