<?php

namespace App\Queries;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Leitura da fila de moderação (reviews denunciadas). */
class DenunciasQuery
{
    /** Chave da cache do número mostrado no menu lateral. */
    public const CACHE_PENDENTES = 'sidebar.denuncias_pendentes';

    /**
     * Reviews denunciadas, uma linha por review, com o total de denúncias
     * (as mais denunciadas primeiro).
     *
     * @return Collection<int, object>
     */
    public function fila(): Collection
    {
        return DB::table('denuncias')
            ->join('reviews', 'denuncias.review_id', 'reviews.id')
            ->join('users', 'reviews.user_id', 'users.id')
            ->join('jogos', 'reviews.jogo_id', 'jogos.id')
            ->select(
                'reviews.id as review_id',
                'reviews.comentario',
                'reviews.rating',
                'users.id as autor_id',
                'users.name as autor',
                'jogos.nome as jogo_nome',
                'jogos.id as jogo_id',
                DB::raw('COUNT(denuncias.id) as total_denuncias')
            )
            ->groupBy('reviews.id', 'reviews.comentario', 'reviews.rating', 'users.id', 'users.name', 'jogos.nome', 'jogos.id')
            ->orderByDesc('total_denuncias')
            ->get();
    }

    /** Número de reviews à espera de moderação (cache de 60 s: aparece em todas as páginas). */
    public function totalPendentes(): int
    {
        return Cache::remember(self::CACHE_PENDENTES, 60,
            fn () => DB::table('denuncias')->distinct('review_id')->count('review_id'));
    }

    /** Chamado sempre que a fila muda, para o número do menu atualizar logo. */
    public static function limparCache(): void
    {
        Cache::forget(self::CACHE_PENDENTES);
    }
}
