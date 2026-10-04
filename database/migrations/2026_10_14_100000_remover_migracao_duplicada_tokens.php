<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Limpeza: a migração 2026_09_28_121951_create_personal_access_tokens_table
 * era um duplicado (o Sanctum foi instalado duas vezes) e foi apagada.
 * Em bases de dados onde já tinha corrido, tira-se também o registo dela da
 * tabela "migrations", para o "php artisan migrate:status" ficar limpo.
 * A tabela personal_access_tokens continua a pertencer à migração original
 * (2026_09_28_111952).
 */
return new class extends Migration
{
    private const DUPLICADA = '2026_09_28_121951_create_personal_access_tokens_table';

    public function up(): void
    {
        DB::table(config('database.migrations.table', 'migrations'))->where('migration', self::DUPLICADA)->delete();
    }

    public function down(): void
    {
        // Nada a repor: a migração apagada não fazia nada (a tabela já existia)
    }
};
