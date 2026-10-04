<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Ficheiros de imagem (capa + galeria) associados a jogos.
 *
 * Quando um jogo ou um estúdio é apagado, a base de dados apaga as linhas
 * em cascata, mas os ficheiros no disco ficavam esquecidos (auditoria
 * B10). Os serviços usam esta classe para saber que ficheiros apagar
 * ANTES de apagarem as linhas.
 */
class FicheirosJogos
{
    /**
     * Caminhos (no disco "public") da capa, das imagens da galeria e das
     * respetivas miniaturas de cada jogo da lista.
     *
     * @param  array<int>  $idsJogos
     * @return array<int, string>
     */
    public static function caminhos(array $idsJogos): array
    {
        if (empty($idsJogos)) {
            return [];
        }

        $capas = DB::table('jogos')->whereIn('id', $idsJogos)->whereNotNull('capa')->pluck('capa');
        $galeria = DB::table('imagens_jogo')->whereIn('jogo_id', $idsJogos)->pluck('caminho');

        $originais = $capas->merge($galeria);

        // As miniaturas (jogos/mini/...) também têm de ir
        return $originais->merge($originais->map(fn ($caminho) => Imagens::caminhoMiniatura($caminho)))->all();
    }
}
