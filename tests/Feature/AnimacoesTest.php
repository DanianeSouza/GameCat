<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * As animações (resources/js/animacoes.js) são montadas no browser; aqui
 * confirma-se que cada página tem o "lugar" certo para elas e que as
 * opções chegam em JSON válido.
 */
class AnimacoesTest extends TestCase
{
    use RefreshDatabase;

    protected function criarJogoComImagens(int $quantas): int
    {
        $estudioId = DB::table('estudios')->insertGetId(['nome' => 'Rare', 'created_at' => now(), 'updated_at' => now()]);
        $jogoId = DB::table('jogos')->insertGetId([
            'nome' => 'Sea of Thieves', 'data_lancamento' => '2018-03-20', 'estudio_id' => $estudioId,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        for ($i = 1; $i <= $quantas; $i++) {
            DB::table('imagens_jogo')->insert([
                'jogo_id' => $jogoId, 'caminho' => "jogos/galeria/{$i}.png", 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        return $jogoId;
    }

    public function test_cada_pagina_tem_a_sua_animacao(): void
    {
        $this->get(route('home'))->assertSee('data-animacao="desfile"', false);
        $this->get(route('jogos.index'))->assertSee('data-animacao="arcade"', false);
        $this->get(route('plataformas.index'))->assertSee('data-animacao="orbitas"', false);
        $this->actingAs(User::factory()->create())->get(route('estatisticas'))->assertSee('data-animacao="grafico"', false);
        auth()->logout();
        $this->get(route('login'))->assertSee('data-animacao="saturno"', false);
        $this->get(route('password.request'))->assertSee('data-animacao="corredor"', false);
        $this->get(route('register'))->assertSee('data-animacao="hiperespaco"', false);
        $this->get(route('estudios.index'))->assertSee('data-animacao="globo"', false);
        $this->get('/pagina-que-nao-existe')->assertSee('data-animacao="chuva-glifos"', false);
    }

    public function test_todas_as_paginas_tem_o_fundo_animado(): void
    {
        $this->get(route('home'))->assertSee('class="fundo-site"', false);
        $this->get(route('login'))->assertSee('class="fundo-site"', false);
        $this->get('/pagina-que-nao-existe')->assertSee('class="fundo-site"', false);
    }

    public function test_layouts_incluem_o_ecra_de_carregamento(): void
    {
        $this->get(route('home'))->assertSee('id="carregamento"', false);
        $this->get(route('login'))->assertSee('id="carregamento"', false);
    }

    public function test_galeria_tem_setas_zoom_e_miniaturas(): void
    {
        $sem = $this->criarJogoComImagens(0);
        $this->get(route('jogos.show', $sem))->assertDontSee('data-galeria', false);

        $com = $this->criarJogoComImagens(3);
        $this->get(route('jogos.show', $com))
            ->assertSee('data-galeria', false)
            ->assertSee('data-galeria-seguinte', false)
            ->assertSee('data-lightbox', false)
            ->assertSee('data-carrossel', false)
            ->assertDontSee('galeria-esfera', false);
    }

    public function test_zona_de_descanso_visitante_tem_uma_atividade_e_membro_todas(): void
    {
        $visitante = $this->get(route('descanso'))->assertOk()->getContent();
        $this->assertSame(1, substr_count($visitante, 'animacao--interativa'));
        $this->assertStringContainsString('data-animacao="lago"', $visitante);
        $this->assertStringNotContainsString('data-animacao="corredor"', $visitante);

        $membro = $this->actingAs(User::factory()->create())->get(route('descanso'))->assertOk()->getContent();
        foreach (['lago', 'corredor', 'mira', 'pong', 'bolhas', 'caleidoscopio'] as $nome) {
            $this->assertStringContainsString("data-animacao=\"{$nome}\"", $membro);
        }
    }

    public function test_opcoes_da_animacao_sao_json_valido(): void
    {
        $html = $this->get(route('estudios.index'))->getContent();
        preg_match('/data-animacao="globo" data-props="([^"]*)"/', $html, $m);

        $props = json_decode(html_entity_decode($m[1] ?? ''), true);
        $this->assertIsArray($props);
        $this->assertSame('transparent', $props['background']);
    }

    // ---------- Números a contar / favorito com efeito ----------

    public function test_numeros_das_estatisticas_estao_marcados_para_contar(): void
    {
        $this->criarJogoComImagens(0);

        $this->get(route('home'))->assertSee('data-contar="1"', false);
        $this->actingAs(User::factory()->create())->get(route('estatisticas'))->assertSee('data-contar=', false);
    }

    public function test_favorito_responde_em_json_para_a_animacao(): void
    {
        $jogoId = $this->criarJogoComImagens(0);
        $user = User::factory()->create();

        $this->actingAs($user)->postJson(route('favoritos.toggle', $jogoId))
            ->assertOk()->assertJson(['favorito' => true]);
        $this->assertDatabaseHas('favoritos', ['user_id' => $user->id, 'jogo_id' => $jogoId]);

        $this->actingAs($user)->postJson(route('favoritos.toggle', $jogoId))
            ->assertOk()->assertJson(['favorito' => false]);
        $this->assertDatabaseMissing('favoritos', ['user_id' => $user->id, 'jogo_id' => $jogoId]);
    }

    public function test_favorito_sem_javascript_continua_a_redirecionar(): void
    {
        $jogoId = $this->criarJogoComImagens(0);

        $this->actingAs(User::factory()->create())
            ->from(route('jogos.show', $jogoId))
            ->post(route('favoritos.toggle', $jogoId))
            ->assertRedirect(route('jogos.show', $jogoId));
    }

    public function test_ficha_tem_o_botao_de_favorito_animado(): void
    {
        $jogoId = $this->criarJogoComImagens(0);

        $this->actingAs(User::factory()->create())->get(route('jogos.show', $jogoId))
            ->assertSee('data-favorito', false)
            ->assertSee('favorito__coracao', false);
    }
}
