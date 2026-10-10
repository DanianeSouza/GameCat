<?php

namespace App\Support;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Registo de auditoria: grava uma linha sempre que acontece uma ação
 * administrativa ou de moderação (criar/apagar jogos, mudar papéis,
 * apagar reviews de outros…), com quem a fez (o utilizador com sessão).
 * É a única peça de app/Support que escreve na base de dados: funciona
 * como um "log" chamado pelos serviços. A leitura está em AuditoriaQuery.
 */
class Auditoria
{
    /**
     * @param  string  $acao  código curto, ex.: "jogo.apagado"
     * @param  string|null  $detalhes  texto legível, ex.: "Jogo #3 (Halo)"
     */
    public static function registar(string $acao, ?string $detalhes = null): void
    {
        DB::table('registos_auditoria')->insert([
            'user_id' => Auth::id(),
            'acao' => $acao,
            'detalhes' => $detalhes,
            'created_at' => now(),
        ]);
    }

}
