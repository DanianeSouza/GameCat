<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Plataformas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Catálogo geral: secções por plataforma (Mobile, PC, Consolas),
 * editoras, lojas e filtros do catálogo.
 */
class PlataformasEditorasTest extends TestCase
{
    use RefreshDatabase;

    protected function criarJogo(string $nome, array $plataformas = [], ?string $editora = null, array $lojas = []): int
    {
        $estudio = DB::table('estudios')->insertGetId(['nome' => 'Estúdio ' . md5($nome), 'created_at' => now(), 'updated_at' => now()]);
        $jogo = DB::table('jogos')->insertGetId([
            'nome' => $nome, 'data_lancamento' => '2020-01-01', 'estudio_id' => $estudio, 'created_at' => now(), 'updated_at' => now(),
        ]);

        foreach (DB::table('plataformas')->whereIn('slug', $plataformas)->pluck('id') as $id) {
            DB::table('jogo_plataforma')->insert(['jogo_id' => $jogo, 'plataforma_id' => $id]);
        }
        if ($editora) {
            $editoraId = DB::table('editoras')->where('nome', $editora)->value('id')
                ?? DB::table('editoras')->insertGetId(['nome' => $editora, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('jogo_editora')->insert(['jogo_id' => $jogo, 'editora_id' => $editoraId]);
        }
        foreach ($lojas as $slug => $nomeLoja) {
            $lojaId = DB::table('lojas')->where('slug', $slug)->value('id')
                ?? DB::table('lojas')->insertGetId(['nome' => $nomeLoja, 'slug' => $slug, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('jogo_loja')->insert(['jogo_id' => $jogo, 'loja_id' => $lojaId]);
        }

        return $jogo;
    }

    // ---------- Famílias ----------

    public function test_familia_e_deduzida_do_slug_da_plataforma(): void
    {
        $this->assertSame('playstation', Plataformas::familiaDe('playstation5'));
        $this->assertSame('playstation', Plataformas::familiaDe('ps-vita'));
        $this->assertSame('xbox', Plataformas::familiaDe('xbox360'));
        $this->assertSame('nintendo', Plataformas::familiaDe('nintendo-switch'));
        $this->assertSame('nintendo', Plataformas::familiaDe('wii-u'));
        $this->assertSame('pc', Plataformas::familiaDe('macos'));
        $this->assertSame('android', Plataformas::familiaDe('android'));
        $this->assertSame('ios', Plataformas::familiaDe('ios'));
        $this->assertSame('outra', Plataformas::familiaDe('sega-saturn'));
    }

    public function test_instalacao_cria_as_plataformas_base(): void
    {
        $this->assertEqualsCanonicalizing(array_keys(Plataformas::BASE), DB::table('plataformas')->pluck('slug')->all());
    }

    // ---------- Secções ----------

    public function test_pagina_de_plataformas_mostra_as_seccoes_com_jogos(): void
    {
        $this->criarJogo('Minecraft', ['android', 'ios', 'pc']);
        $this->criarJogo('God of War', ['playstation4', 'pc']);

        $resposta = $this->get(route('plataformas.index'))
            ->assertOk()
            ->assertSeeInOrder(['Mobile', 'Android', 'iOS', 'PC', 'Consolas', 'PlayStation']);

        // O rodapé lista todas as famílias; o conteúdo da página só as que têm jogos.
        $conteudo = Str::between($resposta->getContent(), '<main', '</main>');
        $this->assertStringContainsString('PlayStation', $conteudo);
        $this->assertStringNotContainsString('Nintendo', $conteudo);
    }

    public function test_seccao_mostra_so_os_jogos_da_familia_e_filtra_por_plataforma(): void
    {
        $this->criarJogo('God of War', ['playstation4', 'pc']);
        $this->criarJogo('Spider-Man 2', ['playstation5']);
        $this->criarJogo('Halo Infinite', ['xbox-series-x', 'pc']);

        $this->get(route('plataformas.show', 'playstation'))
            ->assertOk()
            ->assertSee('God of War')
            ->assertSee('Spider-Man 2')
            ->assertDontSee('Halo Infinite');

        $this->get(route('plataformas.show', ['playstation', 'plataforma' => 'playstation5']))
            ->assertSee('Spider-Man 2')
            ->assertDontSee('God of War');
    }

    public function test_seccao_desconhecida_da_404(): void
    {
        $this->get('/plataformas/sega')->assertNotFound();
    }

    // ---------- Editoras ----------

    public function test_editoras_e_jogos_de_cada_editora(): void
    {
        $this->criarJogo('Assassin\'s Creed', ['pc'], 'Ubisoft');
        $this->criarJogo('Far Cry', ['pc'], 'Ubisoft');
        $this->criarJogo('FIFA', ['pc'], 'Electronic Arts');
        $ubisoft = DB::table('editoras')->where('nome', 'Ubisoft')->value('id');

        $this->get(route('editoras.index'))->assertOk()->assertSeeInOrder(['Ubisoft', 'Electronic Arts']); // mais jogos primeiro

        $this->get(route('editoras.show', $ubisoft))
            ->assertOk()
            ->assertSee('Far Cry')
            ->assertDontSee('FIFA');
    }

    public function test_editora_inexistente_da_404(): void
    {
        $this->get(route('editoras.show', 999))->assertNotFound();
    }

    // ---------- Catálogo, ficha e API ----------

    public function test_catalogo_filtra_por_familia_editora_e_loja(): void
    {
        $this->criarJogo('Minecraft', ['android', 'pc'], 'Mojang', ['google-play' => 'Google Play']);
        $this->criarJogo('Halo Infinite', ['xbox-series-x'], 'Xbox Game Studios', ['steam' => 'Steam']);
        $mojang = DB::table('editoras')->where('nome', 'Mojang')->value('id');

        $this->get(route('jogos.index', ['familia' => 'android']))->assertSee('Minecraft')->assertDontSee('Halo Infinite');
        $this->get(route('jogos.index', ['editora' => $mojang]))->assertSee('Minecraft')->assertDontSee('Halo Infinite');
        $this->get(route('jogos.index', ['loja' => 'steam']))->assertSee('Halo Infinite')->assertDontSee('>Minecraft<', false);
    }

    public function test_ficha_mostra_onde_jogar(): void
    {
        $jogo = $this->criarJogo('Minecraft', ['android', 'ios', 'playstation4'], 'Mojang', ['google-play' => 'Google Play']);

        $this->get(route('jogos.show', $jogo))
            ->assertOk()
            ->assertSee('Onde jogar')
            ->assertSee('PlayStation 4')
            ->assertSee('Google Play')
            ->assertSee(route('plataformas.show', 'android'), false)
            ->assertSee(route('editoras.show', DB::table('editoras')->value('id')), false);
    }

    public function test_api_devolve_as_plataformas_do_jogo(): void
    {
        $jogo = $this->criarJogo('Minecraft', ['android', 'pc']);
        $token = User::factory()->create()->createToken('t')->plainTextToken;

        $this->withToken($token)->getJson("/api/jogos/{$jogo}")
            ->assertOk()
            ->assertJsonCount(2, 'plataformas')
            ->assertJsonFragment(['slug' => 'android', 'familia' => 'android']);
    }

    public function test_manifesto_da_app_usa_o_nome_configurado(): void
    {
        config(['app.name' => 'Nome de Teste']);

        $this->get(route('manifest'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/manifest+json')
            ->assertJsonPath('name', 'Nome de Teste');
    }
}
