<?php

namespace App\Support;

/**
 * Badges/conquistas simples, calculadas na hora a partir das estatísticas
 * do utilizador — sem tabela própria, por isso nunca ficam desatualizadas
 * e não precisam de nenhuma tarefa em segundo plano a recalculá-las.
 */
class Badges
{
    /**
     * @param  array{reviews?: int, favoritos?: int, seguidos?: int, respostas?: int}  $stats
     * @return array<int, array{nome: string, descricao: string, icone: string, lucide: string, cor: string}>
     *
     * "icone" é o emoji original; "lucide" e "cor" são usados pelo design atual
     * (nome do ícone Lucide e classe de cor do Tailwind).
     */
    public static function calcular(array $stats): array
    {
        $reviews = $stats['reviews'] ?? 0;
        $favoritos = $stats['favoritos'] ?? 0;
        $seguidos = $stats['seguidos'] ?? 0;
        $respostas = $stats['respostas'] ?? 0;

        $badges = [];

        if ($reviews >= 1) {
            $badges[] = ['nome' => 'Primeira Review', 'descricao' => 'Escreveu a primeira review.', 'icone' => '📝', 'lucide' => 'square-pen', 'cor' => 'text-primary'];
        }
        if ($reviews >= 5) {
            $badges[] = ['nome' => 'Crítico', 'descricao' => 'Escreveu 5 ou mais reviews.', 'icone' => '⭐', 'lucide' => 'star', 'cor' => 'text-gold'];
        }
        if ($reviews >= 15) {
            $badges[] = ['nome' => 'Crítico Experiente', 'descricao' => 'Escreveu 15 ou mais reviews.', 'icone' => '🏆', 'lucide' => 'trophy', 'cor' => 'text-gold'];
        }
        if ($favoritos >= 5) {
            $badges[] = ['nome' => 'Colecionador', 'descricao' => 'Tem 5 ou mais jogos favoritos.', 'icone' => '💾', 'lucide' => 'heart', 'cor' => 'text-danger'];
        }
        if ($seguidos >= 3) {
            $badges[] = ['nome' => 'Fã Dedicado', 'descricao' => 'Segue 3 ou mais estúdios.', 'icone' => '🎮', 'lucide' => 'gamepad-2', 'cor' => 'text-violet'];
        }
        if ($respostas >= 5) {
            $badges[] = ['nome' => 'Sociável', 'descricao' => 'Respondeu a 5 ou mais reviews.', 'icone' => '💬', 'lucide' => 'message-square', 'cor' => 'text-cyan'];
        }

        return $badges;
    }
}
