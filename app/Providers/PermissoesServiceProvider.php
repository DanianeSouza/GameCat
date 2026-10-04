<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/**
 * Todas as regras de permissão da aplicação, num só sítio.
 *
 * Usa Gates do Laravel (e não Policies) porque o projeto trabalha com
 * DB::table(), que devolve objetos simples (stdClass) e não Models.
 *
 * Como usar:
 *   - nas rotas:        ->middleware('can:gerir-catalogo')
 *   - nos controllers:  Gate::authorize('apagar-review', $review)
 *   - nas vistas:       @can('apagar-review', $review) ... @endcan
 *
 * Assim o botão só aparece a quem pode usá-lo e o servidor recusa
 * exatamente nos mesmos casos (a regra nunca fica duplicada).
 */
class PermissoesServiceProvider extends ServiceProvider
{
    /** Define cada permissão (Gate) pelo nome usado nas rotas, controllers e vistas. */
    public function boot(): void
    {
        // Administração: estúdios, criar/apagar jogos, utilizadores,
        // exportações CSV e registo de auditoria
        Gate::define('gerir-catalogo', fn (User $user) => $user->isAdmin());

        // Moderação: fila de denúncias e apagar conteúdo de outras pessoas
        Gate::define('moderar', fn (User $user) => $user->podeModerar());

        // Reviews e respostas: o autor apaga o que é seu; quem modera apaga tudo
        Gate::define('apagar-review', fn (User $user, object $review) => $this->eAutorOuModerador($user, $review));
        Gate::define('apagar-resposta', fn (User $user, object $resposta) => $this->eAutorOuModerador($user, $resposta));

        // Ninguém denuncia a própria review (auditoria B6)
        Gate::define('denunciar-review', fn (User $user, object $review) => (int) $review->user_id !== (int) $user->id);

        // Ninguém se segue a si próprio
        Gate::define('seguir-utilizador', fn (User $user, object $alvo) => (int) $alvo->id !== (int) $user->id);

        // Um admin não muda o próprio papel (evita ficar sem administradores)
        Gate::define('alterar-papel', fn (User $user, int $alvoId) => $user->isAdmin() && $alvoId !== (int) $user->id);

        // Suspender, apagar, desligar o 2FA ou mandar link de password a outra conta:
        // só admins, nunca à própria conta e nunca a outro admin (tem de lhe tirar
        // o papel primeiro, o que fica na auditoria)
        Gate::define('gerir-utilizador', fn (User $user, object $alvo) => $user->isAdmin()
            && (int) $alvo->id !== (int) $user->id
            && (int) $alvo->user_type !== User::USER_ADMIN);
    }

    /** O registo ($linha->user_id) pertence ao utilizador, ou este pode moderar. */
    private function eAutorOuModerador(User $user, object $linha): bool
    {
        return (int) $linha->user_id === (int) $user->id || $user->podeModerar();
    }
}
