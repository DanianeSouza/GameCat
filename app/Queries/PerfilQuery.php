<?php

namespace App\Queries;

use App\Support\Badges;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Dados do perfil público de um utilizador (/utilizadores/{id}).
 *
 * Só lê colunas públicas (id, nome, foto, data de registo): o email e o
 * papel nunca saem daqui.
 */
class PerfilQuery
{
    /**
     * @param  int|null  $visitanteId  quem está a ver a página (para o botão "Seguir")
     * @return array<string, mixed> chaves com os nomes usados na vista users.perfil
     */
    /** Passkeys da própria pessoa (página "O meu perfil", secção Segurança). */
    public function passkeys(int $userId): Collection
    {
        return DB::table('passkeys')->where('user_id', $userId)->orderByDesc('created_at')->get();
    }

    public function publico(int $id, ?int $visitanteId): array
    {
        // Contas suspensas ou apagadas a pedido não têm perfil público
        $utilizador = DB::table('users')->where('id', $id)->whereNull('suspenso_em')
            ->select('id', 'name', 'avatar', 'created_at')->firstOrFail();

        $reviews = DB::table('reviews')
            ->join('jogos', 'reviews.jogo_id', 'jogos.id')
            ->where('reviews.user_id', $id)
            ->select('reviews.*', 'jogos.nome as jogo_nome')
            ->orderByDesc('reviews.created_at')
            ->limit(100) // as mais recentes; a média abaixo conta todas
            ->get();

        $media = DB::table('reviews')->where('user_id', $id)->avg('rating');
        $mediaDada = $media !== null ? round((float) $media, 1) : null;

        $contar = fn (string $tabela, string $coluna = 'user_id') => DB::table($tabela)->where($coluna, $id)->count();
        $totalFavoritos = $contar('favoritos');
        $totalSeguidos = $contar('seguidores_estudio');
        $totalRespostas = $contar('respostas_review');
        $totalSeguidores = $contar('seguidores_utilizador', 'seguido_id');
        $totalASeguir = $contar('seguidores_utilizador', 'seguidor_id');

        $totalReviews = $contar('reviews');

        $badges = collect(Badges::calcular([
            'reviews' => $totalReviews,
            'favoritos' => $totalFavoritos,
            'seguidos' => $totalSeguidos,
            'respostas' => $totalRespostas,
        ]));

        $aSeguir = $visitanteId !== null && DB::table('seguidores_utilizador')
            ->where(['seguidor_id' => $visitanteId, 'seguido_id' => $id])
            ->exists();

        return compact(
            'utilizador', 'reviews', 'totalReviews', 'mediaDada', 'totalFavoritos', 'badges', 'totalSeguidos',
            'totalRespostas', 'totalSeguidores', 'totalASeguir', 'aSeguir'
        );
    }
}
