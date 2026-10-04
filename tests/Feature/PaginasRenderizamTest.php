<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Teste de fumo do design: todas as páginas principais abrem sem erros
 * (código 200) para cada tipo de utilizador. Apanha erros nas views Blade,
 * como variáveis em falta ou rotas mal escritas.
 */
class PaginasRenderizamTest extends TestCase
{
    use RefreshDatabase;

    protected int $estudioId;

    protected int $jogoId;

    protected int $autorId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->estudioId = DB::table('estudios')->insertGetId([
            'nome' => 'Playground Games',
            'localizacao' => 'Leamington Spa, Reino Unido',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->jogoId = DB::table('jogos')->insertGetId([
            'nome' => 'Forza Horizon 5',
            'descricao' => 'Corridas em mundo aberto.',
            'data_lancamento' => '2021-11-09',
            'genero' => 'Corrida',
            'pegi' => '3',
            'estudio_id' => $this->estudioId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Plataformas (criadas pela migration): PC e Xbox Series
        DB::table('jogo_plataforma')->insert(
            DB::table('plataformas')->whereIn('slug', ['pc', 'xbox-series-x'])->pluck('id')
                ->map(fn ($id) => ['jogo_id' => $this->jogoId, 'plataforma_id' => $id])->all()
        );

        $autor = User::factory()->create(['name' => 'Inês Moura']);
        $this->autorId = $autor->id;

        $reviewId = DB::table('reviews')->insertGetId([
            'user_id' => $autor->id,
            'jogo_id' => $this->jogoId,
            'rating' => 5,
            'comentario' => 'Paisagens incríveis.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('respostas_review')->insert([
            'review_id' => $reviewId,
            'user_id' => $autor->id,
            'comentario' => 'Concordo.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    protected function paginasPublicas(): array
    {
        return [
            route('home'),
            route('estudios.index'),
            route('jogos.index'),
            route('jogos.index', ['genero' => 'Corrida']),
            route('jogos.porEstudio', $this->estudioId),
            route('jogos.show', $this->jogoId),
            route('plataformas.index'),
            route('editoras.index'),
            route('descanso'),
            route('termos'),
            route('privacidade'),
        ];
    }

    /** Só para quem tem sessão iniciada (visitantes vão para o login). */
    protected function paginasDeMembros(): array
    {
        return [
            route('jogos.comparar'),
            route('jogos.comparar', ['ids' => [$this->jogoId, $this->jogoId]]),
            route('users.perfil', $this->autorId),
            route('estatisticas'),
        ];
    }

    public function test_visitante_e_enviado_para_o_login_nas_paginas_de_membros(): void
    {
        foreach ($this->paginasDeMembros() as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    public function test_visitante_abre_as_paginas_publicas_e_de_autenticacao(): void
    {
        foreach ([...$this->paginasPublicas(), route('login'), route('register'), route('password.request')] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_pagina_inexistente_mostra_a_pagina_404(): void
    {
        $this->get('/esta-pagina-nao-existe')->assertSee('Página não encontrada');
    }

    public function test_utilizador_normal_abre_as_suas_paginas(): void
    {
        $user = User::factory()->create(['user_type' => User::USER_NORMAL]);

        foreach ([...$this->paginasPublicas(), ...$this->paginasDeMembros(), route('dashboard'), route('profile.edit')] as $url) {
            $this->actingAs($user)->get($url)->assertOk();
        }

        // Não altera o catálogo: editar jogos e editoras é só para admins
        $this->actingAs($user)->get(route('jogos.edit', $this->jogoId))->assertForbidden();
        $this->actingAs($user)->get(route('editoras.create'))->assertForbidden();
    }

    public function test_moderador_abre_a_fila_de_denuncias(): void
    {
        $moderador = User::factory()->create(['user_type' => User::USER_MODERATOR]);
        $reviewId = DB::table('reviews')->value('id');
        DB::table('denuncias')->insert([
            'review_id' => $reviewId,
            'user_id' => $moderador->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($moderador)->get(route('dashboard'))->assertOk();
        $this->actingAs($moderador)->get(route('admin.denuncias.index'))->assertOk()->assertSee('Paisagens incríveis.');
    }

    public function test_admin_abre_todas_as_paginas_de_administracao(): void
    {
        $admin = User::factory()->create(['user_type' => User::USER_ADMIN]);

        $paginas = [
            ...$this->paginasPublicas(),
            ...$this->paginasDeMembros(),
            route('dashboard'),
            route('profile.edit'),
            route('editoras.create'),
            route('estudios.create'),
            route('estudios.edit', $this->estudioId),
            route('jogos.create'),
            route('jogos.create', ['estudio_id' => $this->estudioId]),
            route('jogos.edit', $this->jogoId),
            route('admin.users.index'),
            route('admin.denuncias.index'),
            route('admin.auditoria.index'),
        ];

        foreach ($paginas as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }
}
