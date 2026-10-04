<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Marca como verificados os utilizadores criados antes de a
     * verificação de email ter sido ativada, para não bloquear o
     * acesso de quem já tinha conta.
     */
    public function up(): void
    {
        DB::table('users')
            ->whereNull('email_verified_at')
            ->update(['email_verified_at' => now()]);
    }

    public function down(): void
    {
        // Não reverte: não há forma de saber quais tinham sido
        // verificados antes desta migração correr.
    }
};
