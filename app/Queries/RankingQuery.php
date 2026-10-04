<?php

namespace App\Queries;

use Illuminate\Support\Facades\DB;

/** Ranking dos jogos da zona de descanso: o melhor resultado de cada pessoa. */
class RankingQuery
{
    /** Jogos com ranking e o máximo de pontos aceite (trava valores impossíveis). */
    public const JOGOS = [
        'corredor' => 200000,
        'mira' => 60000,
    ];

    /**
     * Ritmo máximo possível de cada jogo, para recusar pontuações que não
     * cabem no tempo jogado (contado pelo servidor desde "partida"):
     *  - pontos por segundo, com folga (o gato no nível 20 faz ~120/s);
     *  - duração mínima (a Mira dura sempre 30 s).
     */
    /** Partidas guardadas por pessoa e por jogo (as melhores). */
    public const MAX_POR_PESSOA = 10;

    public const RITMO = [
        'corredor' => ['por_segundo' => 150, 'minimo_segundos' => 0],
        'mira' => ['por_segundo' => 2500, 'minimo_segundos' => 25],
    ];

    /** @return array{top: array<int, array<string, mixed>>, meu: int|null, posicao: int|null} */
    public function ranking(string $jogo, ?int $userId, int $limite = 10): array
    {
        $melhores = DB::table('pontuacoes')
            ->where('jogo', $jogo)
            ->groupBy('user_id')
            ->select('user_id', DB::raw('max(pontos) as pontos'));

        $top = DB::query()->fromSub($melhores, 'm')
            ->join('users', 'users.id', 'm.user_id')
            ->orderByDesc('m.pontos')->orderBy('users.name')
            ->limit($limite)
            ->get(['users.id', 'users.name', 'users.avatar', 'm.pontos'])
            ->values()
            ->map(fn ($linha, $i) => [
                'posicao' => $i + 1,
                'nome' => $linha->name,
                'avatar' => \App\Support\Avatares::url($linha->avatar),
                'pontos' => (int) $linha->pontos,
                'eu' => $userId && (int) $linha->id === $userId,
            ])->all();

        $meu = $userId ? DB::table('pontuacoes')->where('jogo', $jogo)->where('user_id', $userId)->max('pontos') : null;
        $posicao = $meu !== null
            ? DB::query()->fromSub($melhores, 'm')->where('m.pontos', '>', $meu)->count() + 1
            : null;

        return ['top' => $top, 'meu' => $meu !== null ? (int) $meu : null, 'posicao' => $posicao];
    }

    public function guardar(int $userId, string $jogo, int $pontos): void
    {
        DB::table('pontuacoes')->insert([
            'user_id' => $userId, 'jogo' => $jogo, 'pontos' => $pontos, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->podar($userId, $jogo);
    }

    /**
     * Guarda só as MAX_POR_PESSOA melhores partidas de cada pessoa em cada
     * jogo: o ranking usa a melhor, o resto era espaço a crescer para sempre.
     *
     * @return int linhas apagadas
     */
    public function podar(int $userId, string $jogo): int
    {
        $manter = DB::table('pontuacoes')->where(['user_id' => $userId, 'jogo' => $jogo])
            ->orderByDesc('pontos')->orderByDesc('id')->limit(self::MAX_POR_PESSOA)->pluck('id');

        return DB::table('pontuacoes')->where(['user_id' => $userId, 'jogo' => $jogo])->whereNotIn('id', $manter)->delete();
    }
}
