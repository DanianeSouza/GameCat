<?php

use App\Support\Plataformas;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * O catálogo deixa de ser só Xbox: um jogo pode estar em várias
 * plataformas (PC, PlayStation, Xbox, Nintendo, Android, iOS), ter várias
 * editoras e ser vendido em várias lojas. Daí três tabelas novas e uma
 * tabela de ligação (pivô) para cada uma.
 *
 * A antiga coluna jogos.plataforma (texto, um só valor) é convertida para
 * a nova tabela e depois removida.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plataformas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('rawg_id')->nullable()->unique();
            $table->string('nome', 60);
            $table->string('slug', 60)->unique();
            $table->string('familia', 20)->index(); // ver App\Support\Plataformas::FAMILIAS
            $table->timestamps();
        });

        Schema::create('jogo_plataforma', function (Blueprint $table) {
            $table->foreignId('jogo_id')->constrained('jogos')->cascadeOnDelete();
            $table->foreignId('plataforma_id')->constrained('plataformas')->cascadeOnDelete();
            $table->primary(['jogo_id', 'plataforma_id']);
        });

        Schema::create('editoras', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('rawg_id')->nullable()->unique();
            $table->string('nome', 100);
            $table->timestamps();
        });

        Schema::create('jogo_editora', function (Blueprint $table) {
            $table->foreignId('jogo_id')->constrained('jogos')->cascadeOnDelete();
            $table->foreignId('editora_id')->constrained('editoras')->cascadeOnDelete();
            $table->primary(['jogo_id', 'editora_id']);
        });

        Schema::create('lojas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('rawg_id')->nullable()->unique();
            $table->string('nome', 60);
            $table->string('slug', 60)->unique();
            $table->string('dominio', 100)->nullable(); // ex.: store.steampowered.com
            $table->timestamps();
        });

        Schema::create('jogo_loja', function (Blueprint $table) {
            $table->foreignId('jogo_id')->constrained('jogos')->cascadeOnDelete();
            $table->foreignId('loja_id')->constrained('lojas')->cascadeOnDelete();
            $table->primary(['jogo_id', 'loja_id']);
        });

        // Plataformas base (o formulário de jogo precisa de opções mesmo sem importação)
        foreach (Plataformas::BASE as $slug => $nome) {
            DB::table('plataformas')->insert([
                'nome' => $nome, 'slug' => $slug, 'familia' => Plataformas::familiaDe($slug),
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        // Converter o valor antigo (texto) para a tabela de ligação
        $porNome = DB::table('plataformas')->pluck('id', 'nome');
        DB::table('jogos')->whereNotNull('plataforma')->select('id', 'plataforma')->orderBy('id')
            ->each(function ($jogo) use ($porNome) {
                if (isset($porNome[$jogo->plataforma])) {
                    DB::table('jogo_plataforma')->insertOrIgnore(['jogo_id' => $jogo->id, 'plataforma_id' => $porNome[$jogo->plataforma]]);
                }
            });

        Schema::table('jogos', fn (Blueprint $table) => $table->dropColumn('plataforma'));
    }

    public function down(): void
    {
        Schema::table('jogos', fn (Blueprint $table) => $table->string('plataforma', 50)->nullable());

        Schema::dropIfExists('jogo_loja');
        Schema::dropIfExists('lojas');
        Schema::dropIfExists('jogo_editora');
        Schema::dropIfExists('editoras');
        Schema::dropIfExists('jogo_plataforma');
        Schema::dropIfExists('plataformas');
    }
};
