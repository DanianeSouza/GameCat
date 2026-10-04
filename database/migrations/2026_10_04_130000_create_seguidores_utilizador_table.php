<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Utilizadores que seguem outros utilizadores (botão "Seguir" no perfil
 * público). seguidor_id segue seguido_id; cada par só pode existir uma vez.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seguidores_utilizador', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('seguidor_id');
            $table->unsignedBigInteger('seguido_id');
            $table->foreign('seguidor_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('seguido_id')->references('id')->on('users')->onDelete('cascade');
            $table->unique(['seguidor_id', 'seguido_id']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seguidores_utilizador');
    }
};
