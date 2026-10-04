<?php

namespace App\Services;

use App\Support\Auditoria;
use App\Support\Avatares;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * O que um administrador pode fazer às contas dos outros (área /admin/users).
 *
 * De propósito NÃO há "criar conta" nem "editar nome, email ou password":
 * as pessoas registam-se e tratam dos seus dados; um admin que soubesse ou
 * mudasse a password de alguém podia entrar na conta dessa pessoa. Em vez
 * disso há ferramentas de moderação e de apoio, todas registadas na
 * auditoria:
 *
 *  - suspender / reativar (com motivo): a conta deixa de entrar e perde as
 *    sessões e os tokens da API que tinha abertos;
 *  - enviar o link de reposição de password: a pessoa escolhe a nova, o
 *    admin nunca a vê;
 *  - desativar o 2FA de quem perdeu o telemóvel;
 *  - apagar a conta a pedido (RGPD, direito ao apagamento): os dados
 *    pessoais saem, mas as reviews e respostas ficam, com "Utilizador
 *    removido" como autor, para as conversas não ficarem sem sentido.
 */
class GestaoUtilizadoresService
{
    public const NOME_REMOVIDO = 'Utilizador removido';

    public function suspender(int $id, string $motivo): void
    {
        $user = DB::table('users')->where('id', $id)->firstOrFail();

        DB::table('users')->where('id', $id)->update([
            'suspenso_em' => now(),
            'motivo_suspensao' => $motivo,
            // Um "lembrar-me" antigo deixa de servir
            'remember_token' => Str::random(60),
            'updated_at' => now(),
        ]);
        $this->terminarAcessos($id);

        // Na auditoria só o número da conta (o nome é dado pessoal, ver anonimizar)
        Auditoria::registar('utilizador.suspenso', "Utilizador #{$id}: {$motivo}");
    }

    public function reativar(int $id): void
    {
        DB::table('users')->where('id', $id)->whereNull('anonimizado_em')->firstOrFail();

        DB::table('users')->where('id', $id)->update(['suspenso_em' => null, 'motivo_suspensao' => null, 'updated_at' => now()]);

        Auditoria::registar('utilizador.reativado', "Utilizador #{$id}");
    }

    /**
     * Envia o email normal de "Repor password" (o mesmo de "Esqueci-me da
     * password"). Devolve false se o envio foi travado (pedido muito recente).
     */
    public function enviarLinkPassword(int $id): bool
    {
        $user = DB::table('users')->where('id', $id)->whereNull('anonimizado_em')->firstOrFail();

        $estado = Password::broker()->sendResetLink(['email' => $user->email]);
        if ($estado !== Password::RESET_LINK_SENT) {
            return false;
        }

        Auditoria::registar('utilizador.link_password', "Link de reposição de password enviado ao utilizador #{$id}");

        return true;
    }

    /** Desliga o 2FA (a pessoa volta a ativá-lo no perfil, com o telemóvel novo). */
    public function desativarDoisFatores(int $id): void
    {
        DB::table('users')->where('id', $id)->firstOrFail();

        DB::table('users')->where('id', $id)->update([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'updated_at' => now(),
        ]);

        Auditoria::registar('utilizador.2fa_desativado', "2FA desativado pelo administrador no utilizador #{$id}");
    }

    /**
     * Apaga a conta a pedido da pessoa, sem apagar as reviews: nome, email,
     * foto, password, 2FA, passkeys, favoritos, seguidores, pesquisas e
     * pontuações saem; a linha fica anónima e bloqueada.
     */
    public function anonimizar(int $id): void
    {
        $user = DB::table('users')->where('id', $id)->whereNull('anonimizado_em')->firstOrFail();

        DB::transaction(function () use ($id, $user) {
            DB::table('users')->where('id', $id)->update([
                'name' => self::NOME_REMOVIDO,
                // .invalid: domínio reservado, nunca recebe emails (RFC 2606)
                'email' => "removido-{$id}@gamecat.invalid",
                'password' => Hash::make(Str::random(64)),
                'avatar' => null,
                'remember_token' => Str::random(60),
                'two_factor_secret' => null,
                'two_factor_recovery_codes' => null,
                'two_factor_confirmed_at' => null,
                'anonimizado_em' => now(),
                'suspenso_em' => now(),
                'motivo_suspensao' => 'Conta apagada a pedido',
                'updated_at' => now(),
            ]);

            foreach (['favoritos', 'seguidores_estudio', 'pesquisas_recentes', 'pontuacoes', 'passkeys', 'pedidos_password'] as $tabela) {
                DB::table($tabela)->where('user_id', $id)->delete();
            }
            DB::table('seguidores_utilizador')->where('seguidor_id', $id)->orWhere('seguido_id', $id)->delete();

            // Registos antigos da auditoria que tinham o nome da pessoa
            if ($nome = trim((string) $user->name)) {
                DB::table('registos_auditoria')->where('detalhes', 'like', '%' . $nome . '%')->get(['id', 'detalhes'])
                    ->each(fn ($registo) => DB::table('registos_auditoria')->where('id', $registo->id)
                        ->update(['detalhes' => str_replace($nome, self::NOME_REMOVIDO, $registo->detalhes)]));
            }
        });
        $this->terminarAcessos($id);

        if ($ficheiro = Avatares::ficheiro($user->avatar)) {
            Storage::delete($ficheiro);
        }

        // Na auditoria fica só o id: o nome e o email eram dados pessoais
        Auditoria::registar('utilizador.anonimizado', "Conta #{$id} apagada a pedido (reviews mantidas sem autor)");
    }

    /** Fecha todas as sessões (driver "database") e tokens da API da conta. */
    private function terminarAcessos(int $id): void
    {
        DB::table('sessions')->where('user_id', $id)->delete();
        DB::table('personal_access_tokens')
            ->where('tokenable_type', \App\Models\User::class)
            ->where('tokenable_id', $id)
            ->delete();
    }
}
