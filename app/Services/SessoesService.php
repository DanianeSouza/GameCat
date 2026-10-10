<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Tira o acesso a uma conta em todos os sítios onde estava aberta.
 *
 * Usado quando a password muda, quando um admin suspende a conta e quando
 * a conta é apagada: fecha as sessões web, invalida o "lembrar-me" e
 * cancela os tokens da API.
 */
class SessoesService
{
    /**
     * @param  string|null  $manter  id da sessão a manter aberta (a de quem
     *                               acabou de mudar a própria password)
     */
    public function terminar(int $userId, ?string $manter = null): void
    {
        // Só o driver "database" guarda as sessões numa tabela que se possa limpar
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $userId)
                ->when($manter, fn ($consulta) => $consulta->where('id', '!=', $manter))
                ->delete();
        }

        DB::table('users')->where('id', $userId)->update(['remember_token' => Str::random(60)]);

        DB::table('personal_access_tokens')
            ->where('tokenable_type', User::class)
            ->where('tokenable_id', $userId)
            ->delete();
    }
}
