<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Índices para as consultas mais frequentes (auditoria de outubro, M12):
 * jogos de um estúdio, reviews de um jogo, ordenar por nome/data e o
 * ranking da zona de descanso (melhor pontuação de cada pessoa).
 *
 * Em MySQL as chaves estrangeiras já têm índice; em SQLite não. Por isso
 * cada índice só é criado se ainda não existir.
 */
return new class extends Migration
{
    private const INDICES = [
        'jogos' => [['estudio_id'], ['nome'], ['data_lancamento']],
        'reviews' => [['jogo_id']],
        'favoritos' => [['jogo_id']],
        'jogo_plataforma' => [['plataforma_id']],
        'pontuacoes' => [['jogo', 'user_id', 'pontos']],
    ];

    public function up(): void
    {
        foreach (self::INDICES as $tabela => $indices) {
            if (! Schema::hasTable($tabela)) {
                continue;
            }
            foreach ($indices as $colunas) {
                if (! $this->existe($tabela, $colunas)) {
                    Schema::table($tabela, fn (Blueprint $t) => $t->index($colunas, $this->nome($tabela, $colunas)));
                }
            }
        }
    }

    public function down(): void
    {
        foreach (self::INDICES as $tabela => $indices) {
            foreach ($indices as $colunas) {
                if (Schema::hasTable($tabela) && Schema::hasIndex($tabela, $this->nome($tabela, $colunas))) {
                    Schema::table($tabela, fn (Blueprint $t) => $t->dropIndex($this->nome($tabela, $colunas)));
                }
            }
        }
    }

    /** Já existe um índice que comece por estas colunas? */
    private function existe(string $tabela, array $colunas): bool
    {
        foreach (Schema::getIndexes($tabela) as $indice) {
            if (array_slice($indice['columns'], 0, count($colunas)) === $colunas) {
                return true;
            }
        }

        return false;
    }

    private function nome(string $tabela, array $colunas): string
    {
        return 'idx_' . $tabela . '_' . implode('_', $colunas);
    }
};
