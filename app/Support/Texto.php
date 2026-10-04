<?php

namespace App\Support;

/**
 * Pequenas ajudas de texto para as vistas e consultas.
 */
class Texto
{
    /**
     * "1 jogo", "3 jogos", "0 jogos". O plural, se não for dado, é o
     * singular com "s" (jogo → jogos; denúncia → denúncias).
     * Nas vistas: @contar($total, 'jogo') ou @contar($n, 'seguidor', 'seguidores').
     */
    public static function contar(int|float|string|null $quantidade, string $singular, ?string $plural = null): string
    {
        $n = (int) $quantidade;

        return $n . ' ' . ($n === 1 ? $singular : ($plural ?? $singular . 's'));
    }
}
