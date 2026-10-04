<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cor de destaque de cada jogo (#rrggbb), tirada da capa.
 * Preenchida pela importação, ao gravar uma capa e por "php artisan jogos:cores".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jogos', function (Blueprint $table) {
            $table->string('cor', 7)->nullable()->after('capa');
        });
    }

    public function down(): void
    {
        Schema::table('jogos', function (Blueprint $table) {
            $table->dropColumn('cor');
        });
    }
};
