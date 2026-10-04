<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Arrumações pedidas depois da comparação: botões de criar no mesmo sítio,
 * nova plataforma, títulos iguais, sugestões ao escrever, CSV para o Excel
 * em português, página inicial geral e fundo mais escuro.
 */
class ArrumacoesOutubroTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['user_type' => User::USER_ADMIN]);
    }

    private function criarJogo(string $nome, string $estudio = 'Rare'): int
    {
        $estudioId = DB::table('estudios')->where('nome', $estudio)->value('id')
            ?? DB::table('estudios')->insertGetId(['nome' => $estudio, 'created_at' => now(), 'updated_at' => now()]);

        return DB::table('jogos')->insertGetId([
            'nome' => $nome, 'estudio_id' => $estudioId, 'genero' => 'RPG', 'pegi' => 12,
            'data_lancamento' => '2020-01-01', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    // ---------- Botões de criar ----------

    public function test_admin_ve_novo_jogo_no_catalogo_e_os_outros_botoes_de_criar(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->get(route('jogos.index'))->assertSee(route('jogos.create'), false)->assertSee('Novo jogo');
        $this->actingAs($admin)->get(route('estudios.index'))->assertSee(route('estudios.create'), false);
        $this->actingAs($admin)->get(route('editoras.index'))->assertSee(route('editoras.create'), false);
        $this->actingAs($admin)->get(route('plataformas.index'))->assertSee(route('plataformas.create'), false);
    }

    public function test_quem_nao_e_admin_nao_ve_os_botoes_de_criar(): void
    {
        $this->actingAs(User::factory()->create())->get(route('jogos.index'))->assertDontSee('Novo jogo');
        $this->get(route('plataformas.index'))->assertDontSee('Nova plataforma');
    }

    public function test_botao_de_criar_fica_depois_da_pesquisa_nas_editoras(): void
    {
        $html = $this->actingAs($this->admin())->get(route('editoras.index'))->getContent();
        $this->assertLessThan(strpos($html, route('editoras.create')), strpos($html, 'id="pesquisa-editoras"'));
    }

    // ---------- Nova plataforma ----------

    public function test_admin_cria_uma_plataforma(): void
    {
        $this->actingAs($this->admin())->get(route('plataformas.create'))->assertOk()->assertSee('Nova');

        $this->actingAs($this->admin())->post(route('plataformas.store'), ['nome' => 'Steam Deck', 'familia' => 'pc'])
            ->assertRedirect(route('plataformas.show', 'pc'));

        $this->assertDatabaseHas('plataformas', ['nome' => 'Steam Deck', 'slug' => 'steam-deck', 'familia' => 'pc']);
        $this->assertDatabaseHas('registos_auditoria', ['acao' => 'plataforma.criada']);
    }

    public function test_plataforma_valida_nome_repetido_e_familia(): void
    {
        DB::table('plataformas')->insert(['nome' => 'Steam Deck', 'slug' => 'steam-deck', 'familia' => 'pc', 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($this->admin())->post(route('plataformas.store'), ['nome' => 'Steam Deck', 'familia' => 'marte'])
            ->assertSessionHasErrors(['nome', 'familia']);
    }

    public function test_so_admin_cria_plataformas(): void
    {
        $this->actingAs(User::factory()->create())->get(route('plataformas.create'))->assertForbidden();
    }

    // ---------- Títulos ----------

    public function test_titulos_dos_cabecalhos_usam_o_mesmo_destaque(): void
    {
        $this->get(route('jogos.index'))->assertSee('Catálogo de <span class="texto-destaque">jogos</span>', false);
        $this->get(route('estudios.index'))->assertSee('Diretório de <span class="texto-destaque">estúdios</span>', false);
        $this->get(route('editoras.index'))->assertSee('<span class="texto-destaque">jogos</span>', false);

        foreach (glob(resource_path('views/**/*.blade.php')) ?: [] as $vista) {
            $this->assertDoesNotMatchRegularExpression('/<h1 class="page-title[^"]*">[^<]*<span class="text-(cyan|primary)">/', file_get_contents($vista), $vista);
        }
    }

    // ---------- Sugestões ----------

    public function test_sugestoes_de_jogos_a_partir_de_duas_letras(): void
    {
        $this->criarJogo('Halo Infinite');
        $this->criarJogo('Shadow of Halo');
        $this->criarJogo('Forza Horizon 5');

        $this->getJson(route('pesquisa.sugestoes', ['q' => 'h']))->assertOk()->assertJson(['sugestoes' => []]);

        $sugestoes = $this->getJson(route('pesquisa.sugestoes', ['q' => 'ha']))->assertOk()->json('sugestoes');
        $this->assertSame(['Halo Infinite', 'Shadow of Halo'], array_column($sugestoes, 'nome')); // quem começa vem primeiro
        $this->assertStringContainsString('/detalhes', $sugestoes[0]['url']);
    }

    public function test_sugestoes_de_estudios_e_editoras(): void
    {
        $this->criarJogo('Banjo', 'Rare');
        DB::table('editoras')->insert(['nome' => 'Xbox Game Studios', 'created_at' => now(), 'updated_at' => now()]);

        $this->getJson(route('pesquisa.sugestoes', ['tipo' => 'estudios', 'q' => 'ra']))
            ->assertJsonPath('sugestoes.0.nome', 'Rare')
            ->assertJsonPath('sugestoes.0.detalhe', '1 jogo');
        $this->getJson(route('pesquisa.sugestoes', ['tipo' => 'editoras', 'q' => 'xb']))
            ->assertJsonPath('sugestoes.0.nome', 'Xbox Game Studios');
        $this->getJson(route('pesquisa.sugestoes', ['tipo' => 'utilizadores', 'q' => 'ab']))->assertUnprocessable();
    }

    public function test_caixas_de_pesquisa_so_dizem_pesquisar_e_pedem_sugestoes(): void
    {
        $this->get(route('jogos.index'))->assertSee('placeholder="Pesquisar"', false)->assertSee('data-sugestoes="jogos"', false)
            ->assertDontSee('min. 3 letras')->assertSee('name="url-sugestoes"', false);
        $this->get(route('estudios.index'))->assertSee('data-sugestoes="estudios"', false);
        $this->get(route('editoras.index'))->assertSee('data-sugestoes="editoras"', false);
    }

    public function test_pesquisa_do_catalogo_funciona_com_duas_letras(): void
    {
        $this->criarJogo('Halo Infinite');
        $this->criarJogo('Forza Horizon 5');

        $this->get(route('jogos.index', ['search' => 'ha']))->assertSee('Halo Infinite')->assertDontSee('Forza Horizon 5');
    }

    // ---------- CSV ----------

    public function test_csv_usa_ponto_e_virgula_e_descarrega_como_ficheiro(): void
    {
        $this->criarJogo('Halo, Infinite');

        $resposta = $this->actingAs($this->admin())->get(route('admin.jogos.export'));
        $resposta->assertOk()->assertHeader('Content-Disposition', 'attachment; filename=jogos.csv');
        $csv = $resposta->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString('ID;Nome;', $csv);
        $this->assertStringContainsString('"Halo, Infinite"', $csv);
    }

    // ---------- Página inicial ----------

    public function test_pagina_inicial_e_geral_e_leva_a_todas_as_partes_do_site(): void
    {
        $html = $this->get(route('home'))->assertOk()->assertSee('data-animacao="desfile"', false)->getContent();
        foreach (['jogos.index', 'plataformas.index', 'estudios.index', 'editoras.index', 'descanso', 'register', 'login'] as $rota) {
            $this->assertStringContainsString('href="' . route($rota) . '"', $html, $rota);
        }

        // Com sessão: estatísticas e o painel em vez de entrar/criar conta
        $this->actingAs(User::factory()->create())->get(route('home'))
            ->assertOk()
            ->assertSee('href="' . route('estatisticas') . '"', false)
            ->assertSee('O meu painel');
    }

    public function test_inicio_aparece_no_menu_mesmo_com_sessao_e_o_logotipo_leva_la(): void
    {
        $html = $this->actingAs(User::factory()->create())->get(route('dashboard'))->getContent();
        $this->assertMatchesRegularExpression('/<a href="' . preg_quote(route('home'), '/') . '"[^>]*class="marca/', $html);
        $this->assertStringContainsString('Início', $html);
    }

    // ---------- Fundo ----------

    public function test_site_tem_fundo_mais_escuro_mas_o_ecra_de_entrar_nao(): void
    {
        $this->get(route('home'))->assertSee('<body class="site">', false);
        $this->get(route('login'))->assertDontSee('class="site"', false);
    }

    // ---------- Depois da revisão: pesquisa nas plataformas, Início no menu, animações certas ----------

    public function test_plataformas_tem_pesquisa_com_sugestoes(): void
    {
        $jogo = $this->criarJogo('Gran Turismo 7');
        $ps5 = DB::table('plataformas')->where('slug', 'playstation5')->value('id'); // criada pela migration
        DB::table('jogo_plataforma')->insert(['jogo_id' => $jogo, 'plataforma_id' => $ps5]);

        $this->get(route('plataformas.index'))->assertSee('data-sugestoes="plataformas"', false);
        $this->get(route('plataformas.index', ['search' => 'station 5']))
            ->assertOk()
            ->assertSee('PlayStation 5')
            ->assertSee(route('plataformas.show', ['playstation', 'plataforma' => 'playstation5']), false);

        // "ps5" é como as pessoas escrevem
        $this->getJson(route('pesquisa.sugestoes', ['tipo' => 'plataformas', 'q' => 'ps5']))->assertJsonPath('sugestoes.0.nome', 'PlayStation 5');
        $this->getJson(route('pesquisa.sugestoes', ['tipo' => 'plataformas', 'q' => 'play']))
            ->assertJsonPath('sugestoes.0.nome', 'PlayStation 5')
            ->assertJsonPath('sugestoes.0.detalhe', 'PlayStation · 1 jogo');
    }

    public function test_pesquisa_na_pagina_de_uma_familia_so_procura_nessa_familia(): void
    {
        $gt = $this->criarJogo('Gran Turismo 7');
        $this->criarJogo('Gears 5');
        $ps5 = DB::table('plataformas')->where('slug', 'playstation5')->value('id'); // criada pela migration
        DB::table('jogo_plataforma')->insert(['jogo_id' => $gt, 'plataforma_id' => $ps5]);

        $this->get(route('plataformas.show', ['playstation', 'search' => 'tur']))->assertOk()->assertSee('Gran Turismo 7');
        $this->get(route('plataformas.show', 'playstation'))->assertSee('data-sugestoes-familia="playstation"', false);

        $nomes = array_column($this->getJson(route('pesquisa.sugestoes', ['q' => 'g', 'familia' => 'playstation']))->json('sugestoes'), 'nome');
        $this->assertSame([], $nomes); // 1 letra: ainda nada
        $nomes = array_column($this->getJson(route('pesquisa.sugestoes', ['q' => 'ra', 'familia' => 'playstation']))->json('sugestoes'), 'nome');
        $this->assertSame(['Gran Turismo 7'], $nomes);
    }

    public function test_inicio_esta_nos_links_do_cabecalho(): void
    {
        $html = $this->actingAs(User::factory()->create())->get(route('jogos.index'))->getContent();
        $this->assertMatchesRegularExpression('/class="cabecalho__link"\s*>Início</u', $html);
    }

    public function test_mosaicos_do_inicio_usam_a_animacao_de_cada_pagina(): void
    {
        $html = $this->get(route('home'))->getContent();
        foreach (['arcade', 'orbitas', 'globo', 'sono', 'hiperespaco', 'saturno'] as $cena) {
            $this->assertStringContainsString('data-animacao="' . $cena . '"', $html, $cena);
        }
        $this->assertStringNotContainsString('data-animacao="constelacao"', $html); // é a do dashboard

        $comSessao = $this->actingAs(User::factory()->create())->get(route('home'))->getContent();
        $this->assertStringContainsString('data-animacao="grafico"', $comSessao);
        $this->assertStringContainsString('data-animacao="constelacao"', $comSessao); // "O meu painel" leva ao dashboard
    }
}
