<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pedidos de mudança de password à espera de confirmação por email.
 * A nova password fica guardada já cifrada (hash) e só passa a valer
 * quando o dono da conta abre o link que recebeu. Um pedido por utilizador.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pedidos_password', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('password');            // hash da nova password
            $table->string('token', 64)->unique(); // sha256 do código enviado no link
            $table->timestamp('expira_em');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pedidos_password');
    }
};
