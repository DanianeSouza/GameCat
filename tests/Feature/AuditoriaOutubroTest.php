<?php

namespace Tests\Feature;

use App\Models\User;
use App\Queries\DashboardQuery;
use App\Queries\EstudiosQuery;
use App\Services\PasswordService;
use App\Services\SessoesService;
use App\Support\CachesCatalogo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Mockery;
use Tests\TestCase;

/**
 * Correções da auditoria completa de outubro (segurança e robustez).
 */
class AuditoriaOutubroTest extends TestCase
{
    use RefreshDatabase;

    // ---------- Google + 2FA ----------

    public function test_login_google_numa_conta_com_2fa_pede_o_codigo(): void
    {
        $user = User::factory()->create(['email' => 'com2fa@gmail.com']);
        $user->forceFill([
            'two_factor_secret' => encrypt('SEGREDO'),
            'two_factor_recovery_codes' => encrypt('[]'),
            'two_factor_confirmed_at' => now(),
        ])->save();

        $googleUser = (new GoogleUser)->map(['email' => 'com2fa@gmail.com', 'name' => 'Pessoa'])
            ->setRaw(['email' => 'com2fa@gmail.com', 'email_verified' => true]);
        $driver = Mockery::mock();
        $driver->shouldReceive('user')->andReturn($googleUser);
        Socialite::shouldReceive('driver')->with('google')->andReturn($driver);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('two-factor.login'))
            ->assertSessionHas('login.id', $user->id);
        $this->assertGuest();
    }

    // ---------- Pedidos estranhos dão 404/200, nunca 500 ----------

    public function test_ids_que_nao_sao_numeros_dao_404(): void
    {
        $this->get('/jogos/abc/detalhes')->assertNotFound();
        $this->get('/estudios/abc/jogos')->assertNotFound();
    }

    public function test_filtros_em_forma_de_array_sao_ignorados(): void
    {
        $this->get('/jogos?ordem[]=nome&search[]=x&genero[]=RPG')->assertOk();
        $this->get('/estudios?search[]=x')->assertOk();
        $this->get('/editoras?search[]=x')->assertOk();
    }

    // ---------- Caches em ficheiro (não guardam objetos) ----------

    public function test_caches_de_estudios_e_dashboard_funcionam_em_ficheiro(): void
    {
        config(['cache.default' => 'file']);
        CachesCatalogo::limpar();
        DB::table('estudios')->insert(['nome' => 'Estúdio Cache', 'created_at' => now(), 'updated_at' => now()]);

        app(EstudiosQuery::class)->paraMenus();
        $this->assertSame('Estúdio Cache', app(EstudiosQuery::class)->paraMenus()->first()->nome); // vem da cache
        $this->assertIsArray(Cache::get(EstudiosQuery::CACHE_MENUS));

        app(DashboardQuery::class)->estatisticasAdmin();
        $segunda = app(DashboardQuery::class)->estatisticasAdmin();
        $this->assertInstanceOf(\Illuminate\Support\Collection::class, $segunda['estudiosEmFoco']);
        $this->assertIsArray(Cache::get(DashboardQuery::CACHE_ESTATISTICAS)['estudiosEmFoco']);

        CachesCatalogo::limpar();
    }

    // ---------- Mudar a password termina as outras sessões ----------

    public function test_mudar_password_termina_outras_sessoes_e_troca_remember_token(): void
    {
        config(['session.driver' => 'database']);
        $user = User::factory()->create(['remember_token' => 'antigo']);
        DB::table('sessions')->insert([
            ['id' => 'sessao-noutro-pc', 'user_id' => $user->id, 'ip_address' => '1.1.1.1', 'user_agent' => 'x', 'payload' => '', 'last_activity' => time()],
        ]);

        DB::table('sessions')->insert([
            ['id' => 'esta-sessao', 'user_id' => $user->id, 'ip_address' => '1.1.1.1', 'user_agent' => 'x', 'payload' => '', 'last_activity' => time()],
        ]);
        $user->createToken('telemovel');

        app(SessoesService::class)->terminar($user->id, manter: 'esta-sessao');

        $this->assertDatabaseMissing('sessions', ['id' => 'sessao-noutro-pc']);
        $this->assertDatabaseHas('sessions', ['id' => 'esta-sessao']);
        $this->assertSame(0, $user->tokens()->count());
        $this->assertNotSame('antigo', $user->fresh()->remember_token);
    }

    // ---------- Limite nos toggles ----------

    public function test_favoritos_tem_limite_de_pedidos(): void
    {
        $user = User::factory()->create();
        $estudio = DB::table('estudios')->insertGetId(['nome' => 'E', 'created_at' => now(), 'updated_at' => now()]);
        $jogo = DB::table('jogos')->insertGetId(['nome' => 'J', 'estudio_id' => $estudio, 'genero' => 'RPG', 'pegi' => 12, 'data_lancamento' => '2020-01-01', 'created_at' => now(), 'updated_at' => now()]);

        for ($i = 0; $i < 60; $i++) {
            $this->actingAs($user)->post(route('favoritos.toggle', $jogo));
        }
        $this->actingAs($user)->post(route('favoritos.toggle', $jogo))->assertStatus(429);
    }

    // ---------- Dashboard sem CDN e cabeçalhos animados ----------

    public function test_dashboard_do_admin_nao_carrega_scripts_de_outros_sites(): void
    {
        $admin = User::factory()->create(['user_type' => User::USER_ADMIN]);

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('cdn.jsdelivr.net')
            ->assertSee('data-dias=', false)
            ->assertSee('data-animacao="constelacao"', false);
    }

    public function test_zona_de_descanso_tem_o_gato_a_dormir_e_som_no_lago(): void
    {
        $this->get(route('descanso'))
            ->assertOk()
            ->assertSee('data-animacao="sono"', false)
            ->assertSee('data-som', false); // botão de som também no Lago de luz
    }

    // ---------- Email em baixo ao pedir nova password ----------

    public function test_falha_no_email_anula_o_pedido_de_password(): void
    {
        $user = User::factory()->create();
        \Illuminate\Support\Facades\Notification::shouldReceive('send')->andThrow(new \RuntimeException('SMTP em baixo'));

        $this->assertFalse(app(PasswordService::class)->pedir($user, 'NovaPass123'));
        $this->assertDatabaseMissing('pedidos_password', ['user_id' => $user->id]);
    }


    public function test_abrir_o_link_do_email_nao_muda_a_password(): void
    {
        $user = User::factory()->create(['password' => \Illuminate\Support\Facades\Hash::make('Antiga123')]);
        \Illuminate\Support\Facades\Notification::fake();
        app(PasswordService::class)->pedir($user, 'NovaPass123');
        $codigo = null;
        \Illuminate\Support\Facades\Notification::assertSentTo($user, \App\Notifications\ConfirmarNovaPasswordNotification::class, function ($n) use (&$codigo) {
            $codigo = (new \ReflectionProperty($n, 'codigo'))->getValue($n);

            return true;
        });

        // Um antivírus a "visitar" o link: só vê a página
        $this->get(route('password.alterar.confirmar', $codigo))->assertOk()->assertSee('Confirmar nova password');
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('Antiga123', $user->fresh()->password));

        // A pessoa carrega no botão
        $this->post(route('password.alterar.aplicar', $codigo))->assertRedirect();
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('NovaPass123', $user->fresh()->password));
    }

    public function test_limpeza_guarda_so_as_melhores_pontuacoes_e_apaga_pedidos_expirados(): void
    {
        $user = User::factory()->create();
        foreach (range(1, 15) as $pontos) {
            DB::table('pontuacoes')->insert(['user_id' => $user->id, 'jogo' => 'mira', 'pontos' => $pontos * 100, 'created_at' => now(), 'updated_at' => now()]);
        }
        DB::table('pedidos_password')->insert(['user_id' => $user->id, 'password' => 'x', 'token' => 'y', 'expira_em' => now()->subHour(), 'created_at' => now(), 'updated_at' => now()]);

        $this->artisan('dados:limpar')->assertSuccessful();

        $this->assertSame(10, DB::table('pontuacoes')->where('user_id', $user->id)->count());
        $this->assertSame(1500, (int) DB::table('pontuacoes')->max('pontos')); // a melhor fica
        $this->assertDatabaseCount('pedidos_password', 0);
        $this->artisan('schedule:list')->assertSuccessful();
    }
}
