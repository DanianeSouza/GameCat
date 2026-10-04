<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Registo de auditoria: quem fez o quê e quando, para ações administrativas
 * e de moderação (criar/editar/apagar estúdios e jogos, mudar o papel de
 * um utilizador, apagar/ignorar denúncias). Só tem "created_at" — é um
 * registo que nunca é atualizado, só criado.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registos_auditoria', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('acao');
            $table->text('detalhes')->nullable();
            $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registos_auditoria');
    }
};
