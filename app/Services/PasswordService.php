<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\ConfirmarNovaPasswordNotification;
use App\Support\Auditoria;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Mudança de password em dois passos:
 *
 *  1. pedir(): no perfil, a pessoa indica a password atual e a nova. A nova
 *     fica guardada (cifrada) num pedido pendente e é enviado um email com
 *     um link de confirmação válido durante pouco tempo;
 *  2. confirmar(): ao abrir o link, a nova password passa a valer, as outras
 *     sessões e os tokens da API terminam e o pedido é apagado (o link só
 *     serve uma vez).
 *
 * Assim, quem apanhe uma sessão aberta não consegue trocar a password sem
 * ter também acesso ao email do dono da conta.
 */
class PasswordService
{
    public function __construct(private SessoesService $sessoes)
    {
    }

    /** @return bool false se o email de confirmação não pôde ser enviado (o pedido é anulado) */
    public function pedir(User $user, string $novaPassword): bool
    {
        $codigo = Str::random(48);

        DB::table('pedidos_password')->updateOrInsert(
            ['user_id' => $user->id],
            [
                'password' => Hash::make($novaPassword),
                'token' => hash('sha256', $codigo),
                'expira_em' => now()->addMinutes((int) config('seguranca.confirmar_password_minutos', 60)),
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        try {
            $user->notify(new ConfirmarNovaPasswordNotification($codigo));
        } catch (\Throwable $erro) {
            // Servidor de email em baixo: sem email não há link, por isso o
            // pedido não fica pendurado e a pessoa vê uma mensagem clara
            DB::table('pedidos_password')->where('user_id', $user->id)->delete();
            report($erro);

            return false;
        }

        Auditoria::registar('password.pedido', "Pedido de nova password do utilizador #{$user->id}");

        return true;
    }

    /**
     * @param  int|null  $utilizadorAtual  quem está com sessão iniciada neste browser
     * @param  string|null  $sessaoAtual  a sessão deste browser, que fica aberta se for do dono da conta
     * @return bool false se o link não existir, já tiver sido usado ou tiver expirado
     */
    public function confirmar(string $codigo, ?int $utilizadorAtual = null, ?string $sessaoAtual = null): bool
    {
        $pedido = DB::table('pedidos_password')->where('token', hash('sha256', $codigo))->first();

        if (! $pedido || now()->greaterThan($pedido->expira_em)) {
            if ($pedido) {
                DB::table('pedidos_password')->where('id', $pedido->id)->delete();
            }

            return false;
        }

        $userId = (int) $pedido->user_id;

        DB::transaction(function () use ($userId, $pedido) {
            // O valor já está cifrado: grava-se diretamente, sem voltar a cifrar
            DB::table('users')->where('id', $userId)->update(['password' => $pedido->password, 'updated_at' => now()]);
            DB::table('pedidos_password')->where('id', $pedido->id)->delete();
        });

        // Quem tinha a conta aberta noutro sítio sai; este browser continua, se for do dono
        $this->sessoes->terminar($userId, $utilizadorAtual === $userId ? $sessaoAtual : null);

        Auditoria::registar('password.alterada', "Password do utilizador #{$userId} alterada após confirmação por email");

        return true;
    }

    /** A password foi reposta por outra via ("Esqueci-me"): um pedido pendente deixa de valer. */
    public function anularPedido(int $userId): void
    {
        DB::table('pedidos_password')->where('user_id', $userId)->delete();
    }

    public function temPedidoPendente(User $user): bool
    {
        return DB::table('pedidos_password')->where('user_id', $user->id)->where('expira_em', '>', now())->exists();
    }
}
