<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\ConfirmarNovaPasswordNotification;
use App\Queries\PesquisaRapidaQuery;
use App\Services\PesquisasRecentesService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Melhorias pedidas depois dos testes com utilizadores: permissões,
 * conta (email fixo, password confirmada por email, registo mais rígido),
 * histórico de pesquisa, editoras para admins, privacidade dos autores,
 * lojas e trailers da RAWG e zona de descanso.
 */
class MelhoriasTestesUtilizadoresTest extends TestCase
{
    use RefreshDatabase;

    protected function criarJogo(string $nome = 'Sea of Thieves', array $extra = []): int
    {
        $estudioId = DB::table('estudios')->insertGetId(['nome' => 'Rare ' . md5($nome), 'created_at' => now(), 'updated_at' => now()]);

        return DB::table('jogos')->insertGetId($extra + [
            'nome' => $nome, 'data_lancamento' => '2018-03-20', 'estudio_id' => $estudioId,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    protected function admin(): User
    {
        return User::factory()->create(['user_type' => User::USER_ADMIN]);
    }

    // ---------- Conta: email ----------

    public function test_o_email_nao_pode_ser_alterado_no_perfil(): void
    {
        $user = User::factory()->create(['email' => 'ana@gmail.com', 'name' => 'Ana']);

        $this->actingAs($user)->put(route('user-profile-information.update'), ['name' => 'Ana Ribeiro', 'email' => 'outro@gmail.com']);

        $user->refresh();
        $this->assertSame('Ana Ribeiro', $user->name);
        $this->assertSame('ana@gmail.com', $user->email);
        $this->actingAs($user)->get(route('profile.edit'))->assertSee('O email da conta não pode ser alterado');
    }

    // ---------- Conta: password confirmada por email ----------

    public function test_nova_password_so_vale_depois_de_confirmada_no_email(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('password.alterar'), [
            'current_password' => 'password',
            'password' => 'NovaPassword123',
            'password_confirmation' => 'NovaPassword123',
        ])->assertSessionHasNoErrors();

        // Ainda vale a antiga
        $this->assertTrue(Hash::check('password', $user->fresh()->password));

        $codigo = null;
        Notification::assertSentTo($user, ConfirmarNovaPasswordNotification::class, function ($n) use (&$codigo, $user) {
            $codigo = basename(parse_url($n->toMail($user)->actionUrl, PHP_URL_PATH));

            return true;
        });

        $this->post(route('password.alterar.aplicar', $codigo))->assertRedirect();
        $this->assertTrue(Hash::check('NovaPassword123', $user->fresh()->password));

        // O link só serve uma vez
        $this->post(route('password.alterar.aplicar', $codigo))->assertSessionHas('aviso');
    }

    public function test_link_expirado_nao_muda_a_password(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('password.alterar'), [
            'current_password' => 'password', 'password' => 'NovaPassword123', 'password_confirmation' => 'NovaPassword123',
        ]);
        $codigo = null;
        Notification::assertSentTo($user, ConfirmarNovaPasswordNotification::class, function ($n) use (&$codigo, $user) {
            $codigo = basename(parse_url($n->toMail($user)->actionUrl, PHP_URL_PATH));

            return true;
        });

        $this->travel(2)->hours();
        $this->post(route('password.alterar.aplicar', $codigo))->assertSessionHas('aviso');
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_pedido_de_password_exige_a_atual_e_duas_iguais(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('password.alterar'), [
            'current_password' => 'errada', 'password' => 'NovaPassword123', 'password_confirmation' => 'NovaPassword123',
        ])->assertSessionHasErrorsIn('updatePassword', 'current_password');

        $this->actingAs($user)->post(route('password.alterar'), [
            'current_password' => 'password', 'password' => 'NovaPassword123', 'password_confirmation' => 'Diferente123',
        ])->assertSessionHasErrorsIn('updatePassword', 'password');

        Notification::assertNothingSent();
    }

    public function test_a_rota_antiga_do_fortify_para_mudar_password_ja_nao_existe(): void
    {
        $this->assertFalse(Route::has('user-password.update'));
    }

    // ---------- Registo ----------

    protected function registar(array $dados)
    {
        return $this->post(route('register'), $dados + [
            'name' => 'Rui', 'password' => 'Password123', 'password_confirmation' => 'Password123', 'termos' => '1',
            ...$this->camposAntiBot(),
        ]);
    }

    public function test_registo_recusa_emails_incompletos(): void
    {
        foreach (['rui@gmail', 'rui@', 'rui.gmail.com', 'rui@gmail.c0m'] as $email) {
            $this->registar(['email' => $email])->assertSessionHasErrors('email');
        }
        $this->assertDatabaseCount('users', 0);
    }

    public function test_registo_exige_passwords_iguais(): void
    {
        $this->registar(['email' => 'rui@gmail.com', 'password_confirmation' => 'Outra123'])
            ->assertSessionHasErrors(['password' => 'As duas passwords não são iguais.']);
    }

    // ---------- Histórico de pesquisa ----------

    public function test_pesquisa_no_catalogo_fica_no_historico_do_utilizador(): void
    {
        $user = User::factory()->create();
        $this->criarJogo('Halo Infinite');

        $this->actingAs($user)->get(route('jogos.index', ['search' => 'Halo']))->assertOk();
        $this->actingAs($user)->get(route('jogos.index', ['search' => 'Forza']))->assertOk();
        $this->actingAs($user)->get(route('jogos.index', ['search' => 'Halo']))->assertOk();

        $this->assertSame(['Halo', 'Forza'], app(PesquisaRapidaQuery::class)->recentes($user->id));
        $this->actingAs($user)->get(route('jogos.index'))->assertSee('Pesquisas recentes')->assertSee('Forza');

        // Visitantes não guardam nada
        auth()->logout();
        $this->get(route('jogos.index', ['search' => 'Gears']));
        $this->assertDatabaseMissing('pesquisas_recentes', ['termo' => 'Gears']);
    }

    public function test_pesquisa_rapida_mostra_recentes_e_guarda_e_limpa(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson(route('pesquisa.guardar'), ['termo' => 'Zelda'])->assertOk()->assertJson(['recentes' => ['Zelda']]);
        $this->actingAs($user)->getJson(route('pesquisa.rapida'))->assertJsonPath('recentes', ['Zelda']);

        $this->actingAs($user)->deleteJson(route('pesquisa.limpar'))->assertOk();
        $this->assertDatabaseCount('pesquisas_recentes', 0);
    }

    public function test_historico_guarda_so_as_ultimas_pesquisas(): void
    {
        $user = User::factory()->create();
        foreach (range(1, PesquisasRecentesService::MAXIMO + 3) as $i) {
            $this->travel(1)->seconds();
            app(PesquisasRecentesService::class)->guardar($user->id, "termo {$i}");
        }

        $lista = app(PesquisaRapidaQuery::class)->recentes($user->id);
        $this->assertCount(PesquisasRecentesService::MAXIMO, $lista);
        $this->assertSame('termo ' . (PesquisasRecentesService::MAXIMO + 3), $lista[0]);
    }

    // ---------- Permissões e privacidade ----------

    public function test_visitante_nao_ve_quem_escreveu_as_reviews(): void
    {
        $jogoId = $this->criarJogo();
        $autor = User::factory()->create(['name' => 'Beatriz Antunes']);
        DB::table('reviews')->insert(['jogo_id' => $jogoId, 'user_id' => $autor->id, 'rating' => 4, 'comentario' => 'Muito bom', 'created_at' => now(), 'updated_at' => now()]);

        $this->get(route('jogos.show', $jogoId))
            ->assertSee('Muito bom')
            ->assertSee('Membro da comunidade')
            ->assertDontSee('Beatriz Antunes')
            ->assertDontSee(route('users.perfil', $autor->id));

        $this->actingAs(User::factory()->create())->get(route('jogos.show', $jogoId))->assertSee('Beatriz Antunes');
    }

    public function test_comparar_so_para_quem_tem_sessao(): void
    {
        $this->criarJogo('Halo Infinite');

        $this->get(route('jogos.index'))->assertDontSee('data-comparar', false)->assertDontSee('comparador-form', false);
        $this->get(route('jogos.comparar'))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())->get(route('jogos.index'))->assertSee('data-comparar', false);
    }

    public function test_utilizador_normal_nao_mexe_na_galeria(): void
    {
        Storage::fake(config('filesystems.default'));
        $jogoId = $this->criarJogo();
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('imagens.store', $jogoId), ['imagens' => []])->assertForbidden();
        $this->actingAs($user)->get(route('jogos.show', $jogoId))->assertDontSee(route('imagens.store', $jogoId));
    }

    // ---------- Editoras (admin) ----------

    public function test_admin_cria_edita_e_apaga_editoras(): void
    {
        $admin = $this->admin();
        $jogoId = $this->criarJogo();

        $this->actingAs($admin)->post(route('editoras.store'), ['nome' => 'Ubisoft'])->assertRedirect();
        $id = DB::table('editoras')->where('nome', 'Ubisoft')->value('id');
        DB::table('jogo_editora')->insert(['jogo_id' => $jogoId, 'editora_id' => $id]);

        $this->actingAs($admin)->get(route('editoras.show', $id))->assertSee(route('editoras.edit', $id));
        $this->actingAs($admin)->put(route('editoras.update', $id), ['nome' => 'Ubisoft Entertainment'])->assertRedirect(route('editoras.show', $id));
        $this->assertDatabaseHas('editoras', ['id' => $id, 'nome' => 'Ubisoft Entertainment']);

        // Nome repetido é recusado
        DB::table('editoras')->insert(['nome' => 'EA', 'created_at' => now(), 'updated_at' => now()]);
        $this->actingAs($admin)->put(route('editoras.update', $id), ['nome' => 'EA'])->assertSessionHasErrors('nome');

        $this->actingAs($admin)->delete(route('editoras.destroy', $id))->assertRedirect(route('editoras.index'));
        $this->assertDatabaseMissing('editoras', ['id' => $id]);
        $this->assertDatabaseHas('jogos', ['id' => $jogoId]); // o jogo fica
        $this->assertDatabaseHas('registos_auditoria', ['acao' => 'editora.apagada']);
    }

    public function test_utilizador_normal_nao_edita_editoras(): void
    {
        $id = DB::table('editoras')->insertGetId(['nome' => 'Sony', 'created_at' => now(), 'updated_at' => now()]);
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('editoras.update', $id), ['nome' => 'Hack'])->assertForbidden();
        $this->assertDatabaseHas('editoras', ['id' => $id, 'nome' => 'Sony']);
    }

    // ---------- Lojas, trailers e tradução na ficha ----------

    public function test_ficha_mostra_links_das_lojas_trailers_e_marca_a_descricao_para_traduzir(): void
    {
        $jogoId = $this->criarJogo('Hades', ['rawg_id' => 1, 'descricao' => "First paragraph.\n\nSecond paragraph."]);
        $lojaId = DB::table('lojas')->insertGetId(['nome' => 'Steam', 'slug' => 'steam', 'dominio' => 'store.steampowered.com', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('jogo_loja')->insert(['jogo_id' => $jogoId, 'loja_id' => $lojaId, 'url' => 'https://store.steampowered.com/app/1145360/']);
        DB::table('jogo_videos')->insert(['jogo_id' => $jogoId, 'nome' => 'Launch Trailer', 'imagem' => 'https://media.rawg.io/p.jpg', 'url_max' => 'https://steamcdn.test/t.mp4', 'created_at' => now(), 'updated_at' => now()]);

        $this->get(route('jogos.show', $jogoId))
            ->assertSee('https://store.steampowered.com/app/1145360/', false)
            ->assertSee('Jogar agora')
            ->assertSee('https://steamcdn.test/t.mp4', false)
            ->assertSee('data-traduzir lang="en"', false)
            ->assertSee('<p class="whitespace-pre-line">Second paragraph.</p>', false);
    }

    public function test_comando_extras_vai_buscar_lojas_e_trailers_a_rawg(): void
    {
        config(['services.rawg.key' => 'chave-de-teste', 'services.rawg.url' => 'https://api.rawg.test/api']);
        $jogoId = $this->criarJogo('Hades', ['rawg_id' => 77]);
        $lojaId = DB::table('lojas')->insertGetId(['rawg_id' => 1, 'nome' => 'Steam', 'slug' => 'steam', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('jogo_loja')->insert(['jogo_id' => $jogoId, 'loja_id' => $lojaId]);

        Http::fake([
            'api.rawg.test/api/games/77/stores*' => Http::response(['results' => [
                ['store_id' => 1, 'url' => 'https://store.steampowered.com/app/1145360/'],
                ['store_id' => 1, 'url' => 'javascript:alert(1)'], // ignorado
            ]]),
            'api.rawg.test/api/games/77/movies*' => Http::response(['results' => [
                ['id' => 5, 'name' => 'Trailer', 'preview' => 'https://media.rawg.io/p.jpg', 'data' => ['480' => 'https://x.test/480.mp4', 'max' => 'https://x.test/max.mp4']],
            ]]),
        ]);

        $this->artisan('jogos:extras')->assertSuccessful();

        $this->assertDatabaseHas('jogo_loja', ['jogo_id' => $jogoId, 'url' => 'https://store.steampowered.com/app/1145360/']);
        $this->assertDatabaseHas('jogo_videos', ['jogo_id' => $jogoId, 'url_max' => 'https://x.test/max.mp4']);
    }

    // ---------- Zona de descanso e animações das páginas de conta ----------

    public function test_zona_de_descanso_e_publica_e_aparece_no_menu(): void
    {
        $this->get(route('descanso'))->assertOk()->assertSee('Zona de descanso')->assertSee('é para membros');
        $this->get(route('home'))->assertSee(route('descanso'))->assertDontSee(route('estatisticas'));
    }

    public function test_cada_pagina_de_conta_tem_a_sua_animacao(): void
    {
        $this->get(route('login'))->assertSee('data-animacao="saturno"', false);
        $this->get(route('register'))->assertSee('data-animacao="hiperespaco"', false);
        $this->get(route('password.request'))->assertSee('data-animacao="corredor"', false)->assertSee('Joga uma partida');
    }

    public function test_logotipo_aparece_no_site(): void
    {
        $this->get(route('home'))->assertSee('images/marca/gamecat-emblema-80.webp', false);
        $this->assertFileExists(public_path('images/marca/gamecat-logo-480.webp'));
    }
}
