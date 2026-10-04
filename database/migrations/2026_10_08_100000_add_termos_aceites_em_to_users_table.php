<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Data em que cada pessoa aceitou os Termos de Utilização (no registo ou
 * ao entrar pela primeira vez com a Google). Contas anteriores ficam a null.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('termos_aceites_em')->nullable()->after('email_verified_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('termos_aceites_em');
        });
    }
};
