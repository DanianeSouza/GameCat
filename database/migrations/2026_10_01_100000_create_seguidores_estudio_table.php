<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Utilizadores que seguem um estúdio, para receberem uma notificação por
 * email quando esse estúdio lança um novo jogo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seguidores_estudio', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('estudio_id');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('estudio_id')->references('id')->on('estudios')->onDelete('cascade');
            $table->unique(['user_id', 'estudio_id']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seguidores_estudio');
    }
};
