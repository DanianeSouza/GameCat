<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Checklist de segurança e RGPD: HTTPS/HSTS, proteção contra bots,
 * limites de pedidos, 2FA para contas de gestão e direitos do RGPD
 * (acesso, portabilidade e apagamento).
 */
class SegurancaRgpdTest extends TestCase
{
    use RefreshDatabase;

    protected function criarJogo(): int
    {
        $estudio = DB::table('estudios')->insertGetId(['nome' => 'Rare', 'created_at' => now(), 'updated_at' => now()]);

        return DB::table('jogos')->insertGetId([
            'nome' => 'Sea of Thieves', 'data_lancamento' => '2018-03-20', 'estudio_id' => $estudio,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    protected function dadosRegisto(array $extra = []): array
    {
        return [
            'name' => 'Nova Pessoa', 'email' => 'nova@exemplo.com',
            'password' => 'password123', 'password_confirmation' => 'password123', 'termos' => '1',
            ...$this->camposAntiBot(),
            ...$extra,
        ];
    }

    // ---------- HTTPS ----------

    public function test_com_https_forcado_um_pedido_http_e_redirecionado(): void
    {
        config(['seguranca.forcar_https' => true]);

        $resposta = $this->get('http://localhost/jogos?vista=grelha');

        $resposta->assertStatus(301);
        $this->assertSame('https://localhost/jogos?vista=grelha', $resposta->headers->get('Location'));
    }

    public function test_https_envia_hsts_e_http_nao(): void
    {
        $this->get('https://localhost/')->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        $this->get('http://localhost/')->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_em_desenvolvimento_nao_forca_https(): void
    {
        $this->get('http://localhost/')->assertOk();
    }

    // ---------- Bots no registo ----------

    public function test_registo_normal_continua_a_funcionar(): void
    {
        $this->post(route('register.store'), $this->dadosRegisto());

        $this->assertDatabaseHas('users', ['email' => 'nova@exemplo.com']);
    }

    public function test_registo_com_campo_armadilha_preenchido_e_recusado(): void
    {
        $this->post(route('register.store'), $this->dadosRegisto(['website' => 'http://spam.example']))
            ->assertSessionHasErrors('email');

        $this->assertDatabaseMissing('users', ['email' => 'nova@exemplo.com']);
    }

    public function test_registo_enviado_depressa_demais_e_recusado(): void
    {
        $this->post(route('register.store'), $this->dadosRegisto($this->camposAntiBot(1)));

        $this->assertDatabaseMissing('users', ['email' => 'nova@exemplo.com']);
    }

    public function test_registo_sem_a_marca_de_tempo_ou_adulterada_e_recusado(): void
    {
        $this->post(route('register.store'), $this->dadosRegisto(['formulario_inicio' => '12345']));
        $this->assertDatabaseMissing('users', ['email' => 'nova@exemplo.com']);

        $dados = $this->dadosRegisto();
        unset($dados['formulario_inicio']);
        $this->post(route('register.store'), $dados);
        $this->assertDatabaseMissing('users', ['email' => 'nova@exemplo.com']);
    }

    public function test_formulario_de_registo_traz_a_protecao(): void
    {
        $this->get(route('register'))->assertSee('name="website"', false)->assertSee('name="formulario_inicio"', false);
    }

    // ---------- Limites de pedidos (bots e DDoS ao nível da aplicação) ----------

    public function test_recuperacao_de_password_tem_limite_por_ip(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('password.email'), ['email' => "x{$i}@exemplo.com"])->assertStatus(302);
        }

        $this->post(route('password.email'), ['email' => 'x@exemplo.com'])->assertStatus(429);
    }

    public function test_reviews_tem_limite_contra_spam(): void
    {
        $user = User::factory()->create();
        $jogo = $this->criarJogo();

        for ($i = 0; $i < 10; $i++) {
            $this->actingAs($user)->post(route('reviews.store', $jogo), ['rating' => 4])->assertStatus(302);
        }

        $this->actingAs($user)->post(route('reviews.store', $jogo), ['rating' => 4])->assertStatus(429);
    }

    public function test_api_tem_limite_de_pedidos(): void
    {
        $token = User::factory()->create()->createToken('teste')->plainTextToken;

        for ($i = 0; $i < 60; $i++) {
            $this->withToken($token)->getJson('/api/estudios')->assertOk();
        }

        $this->withToken($token)->getJson('/api/estudios')->assertStatus(429);
    }

    // ---------- 2FA para contas de gestão ----------

    public function test_admin_sem_2fa_e_bloqueado_quando_exigido(): void
    {
        config(['seguranca.exigir_2fa_papeis' => true]);
        $admin = User::factory()->create(['user_type' => User::USER_ADMIN]);

        $this->actingAs($admin)->get(route('admin.users.index'))
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('aviso');
    }

    public function test_admin_com_2fa_entra_quando_exigido(): void
    {
        config(['seguranca.exigir_2fa_papeis' => true]);
        $admin = User::factory()->create(['user_type' => User::USER_ADMIN]);
        $admin->forceFill([
            'two_factor_secret' => encrypt('SEGREDO'),
            'two_factor_recovery_codes' => encrypt(json_encode(['a'])),
            'two_factor_confirmed_at' => now(),
        ])->save();

        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk();
    }

    public function test_sem_exigencia_admin_entra_mas_ve_o_aviso(): void
    {
        $admin = User::factory()->create(['user_type' => User::USER_ADMIN]);

        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk()->assertSee('Ativar 2FA');
    }

    public function test_utilizador_normal_nao_ve_o_aviso_de_2fa(): void
    {
        $this->actingAs(User::factory()->create())->get(route('jogos.index'))->assertDontSee('Ativar 2FA');
    }

    // ---------- RGPD ----------

    public function test_descarregar_os_meus_dados_em_json_sem_segredos(): void
    {
        $user = User::factory()->create(['name' => 'Rita']);
        $jogo = $this->criarJogo();
        DB::table('reviews')->insert(['jogo_id' => $jogo, 'user_id' => $user->id, 'rating' => 5, 'comentario' => 'Top', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('favoritos')->insert(['jogo_id' => $jogo, 'user_id' => $user->id, 'created_at' => now(), 'updated_at' => now()]);

        $resposta = $this->actingAs($user)->get(route('profile.dados'));

        $resposta->assertOk()
            ->assertHeader('Content-Disposition')
            ->assertJsonPath('conta.nome', 'Rita')
            ->assertJsonPath('reviews.0.jogo', 'Sea of Thieves')
            ->assertJsonPath('reviews.0.comentario', 'Top')
            ->assertJsonPath('favoritos.0.jogo', 'Sea of Thieves');
        $this->assertStringContainsString('attachment', $resposta->headers->get('Content-Disposition'));

        $texto = $resposta->getContent();
        $this->assertStringNotContainsString('password', $texto);
        $this->assertStringNotContainsString('two_factor', $texto);
        $this->assertStringNotContainsString($user->password, $texto);
    }

    public function test_descarregar_dados_exige_sessao(): void
    {
        $this->get(route('profile.dados'))->assertRedirect(route('login'));
    }

    public function test_eliminar_conta_apaga_os_dados_associados(): void
    {
        $user = User::factory()->create(['password' => bcrypt('password123')]);
        $jogo = $this->criarJogo();
        DB::table('reviews')->insert(['jogo_id' => $jogo, 'user_id' => $user->id, 'rating' => 5, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('favoritos')->insert(['jogo_id' => $jogo, 'user_id' => $user->id, 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($user)->delete(route('profile.destroy'), ['password' => 'password123']);

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseMissing('reviews', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('favoritos', ['user_id' => $user->id]);
    }

    public function test_pagina_de_privacidade_explica_cookies_direitos_e_acessibilidade(): void
    {
        $this->get(route('privacidade'))
            ->assertOk()
            ->assertSee(config('session.cookie'))
            ->assertDontSee('vista_jogos')
            ->assertDontSee('cdn.jsdelivr.net')
            ->assertSee('CNPD')
            ->assertSee('WCAG 2.1');
    }
}
