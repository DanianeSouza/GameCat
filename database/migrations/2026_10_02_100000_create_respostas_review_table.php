<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Respostas (comentários) a uma review. Um único nível de profundidade:
 * respostas pertencem sempre diretamente à review, não a outra resposta —
 * suficiente para uma conversa simples por baixo de cada review, sem a
 * complexidade de árvores de comentários infinitas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('respostas_review', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('review_id');
            $table->unsignedBigInteger('user_id');
            $table->text('comentario');
            $table->foreign('review_id')->references('id')->on('reviews')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('respostas_review');
    }
};
