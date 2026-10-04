<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Localização de cada estúdio (ex.: "Twycross, Reino Unido"), mostrada nos
 * cartões do diretório de estúdios. Opcional: estúdios já existentes ficam
 * sem localização até um administrador a preencher.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('estudios', function (Blueprint $table) {
            $table->string('localizacao', 120)->nullable()->after('nome');
        });
    }

    public function down(): void
    {
        Schema::table('estudios', function (Blueprint $table) {
            $table->dropColumn('localizacao');
        });
    }
};
