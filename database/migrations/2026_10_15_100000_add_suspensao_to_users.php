<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Gestão de contas pelo administrador:
 *  - suspenso_em / motivo_suspensao: a conta deixa de conseguir entrar
 *    (web e API) até ser reativada; o motivo fica registado;
 *  - anonimizado_em: conta apagada a pedido da pessoa. Os dados pessoais
 *    saem, mas as reviews ficam (com "Utilizador removido" como autor).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('suspenso_em')->nullable()->after('user_type');
            $table->string('motivo_suspensao', 255)->nullable()->after('suspenso_em');
            $table->timestamp('anonimizado_em')->nullable()->after('motivo_suspensao');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['suspenso_em', 'motivo_suspensao', 'anonimizado_em']);
        });
    }
};
