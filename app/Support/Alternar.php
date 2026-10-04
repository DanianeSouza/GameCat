<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Botões "interruptor" (favorito, seguir estúdio, seguir utilizador):
 * se a ligação já existe, apaga-a; se não existe, cria-a.
 *
 * Antes, cada controller repetia estas mesmas 15 linhas.
 */
class Alternar
{
    /**
     * @param  string  $tabela  ex.: "favoritos"
     * @param  array<string, mixed>  $chave  colunas que identificam a ligação, ex.: ['jogo_id' => 3, 'user_id' => 7]
     * @return bool true se a ligação ficou criada, false se foi removida
     */
    public static function ligacao(string $tabela, array $chave): bool
    {
        $apagadas = DB::table($tabela)->where($chave)->delete();

        if ($apagadas) {
            return false;
        }

        // insertOrIgnore: dois cliques ao mesmo tempo já não dão erro 500 por
        // chave duplicada (o segundo simplesmente não insere nada)
        DB::table($tabela)->insertOrIgnore($chave + ['created_at' => now(), 'updated_at' => now()]);

        return true;
    }
}
