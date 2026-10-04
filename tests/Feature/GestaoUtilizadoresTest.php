<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * O que o administrador pode (e não pode) fazer às contas dos outros:
 * suspender/reativar, link de password, desativar 2FA e apagar a pedido.
 * Criar contas e editar nome/email/password de outra pessoa não existe.
 */
class GestaoUtilizadoresTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['user_type' => User::USER_ADMIN]);
    }

    // ---------- Suspender ----------

    public function test_admin_suspende_com_motivo_e_a_pessoa_nao_consegue_entrar(): void
    {
        $alvo = User::factory()->create(['email' => 'alvo@exemplo.pt', 'password' => 'Segredo123']);

        $this->actingAs($this->admin())->post(route('admin.users.suspender', $alvo->id), ['motivo' => 'Spam nas reviews'])
            ->assertSessionHas('message', 'Conta suspensa.');
        $this->assertNotNull($alvo->fresh()->suspenso_em);
        $this->assertDatabaseHas('registos_auditoria', ['acao' => 'utilizador.suspenso']);
        auth()->logout();

        $this->post(route('login'), ['email' => 'alvo@exemplo.pt', 'password' => 'Segredo123'])
            ->assertSessionHasErrors(['email' => 'A tua conta está suspensa: Spam nas reviews. Se achas que é um engano, contacta-nos.']);
        $this->assertGuest();
    }

    public function test_password_errada_numa_conta_suspensa_nao_revela_a_suspensao(): void
    {
        $alvo = User::factory()->create(['email' => 'alvo@exemplo.pt', 'suspenso_em' => now(), 'motivo_suspensao' => 'Spam']);

        $resposta = $this->post(route('login'), ['email' => 'alvo@exemplo.pt', 'password' => 'errada']);
        $resposta->assertSessionHasErrors('email');
        $this->assertStringNotContainsString('suspensa', session('errors')->first('email'));
    }

    public function test_suspender_exige_motivo(): void
    {
        $alvo = User::factory()->create();
        $this->actingAs($this->admin())->post(route('admin.users.suspender', $alvo->id), ['motivo' => ''])
            ->assertSessionHasErrors('motivo');
        $this->assertNull($alvo->fresh()->suspenso_em);
    }

    public function test_sessao_aberta_de_conta_suspensa_e_terminada(): void
    {
        $alvo = User::factory()->create(['suspenso_em' => now(), 'motivo_suspensao' => 'Linguagem ofensiva']);

        $this->actingAs($alvo)->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_api_recusa_conta_suspensa_no_login_e_com_token_antigo(): void
    {
        $alvo = User::factory()->create(['email' => 'api@exemplo.pt', 'password' => 'Segredo123']);
        $token = $alvo->createToken('antigo')->plainTextToken;
        $alvo->forceFill(['suspenso_em' => now(), 'motivo_suspensao' => 'Spam'])->save();

        $this->postJson('/api/login', ['email' => 'api@exemplo.pt', 'password' => 'Segredo123'])->assertForbidden();
        $this->withToken($token)->getJson('/api/me')->assertForbidden();
    }

    public function test_suspender_fecha_os_tokens_da_api(): void
    {
        $alvo = User::factory()->create();
        $alvo->createToken('telemovel');

        $this->actingAs($this->admin())->post(route('admin.users.suspender', $alvo->id), ['motivo' => 'Conta comprometida']);
        $this->assertSame(0, $alvo->tokens()->count());
    }

    public function test_reativar_volta_a_deixar_entrar(): void
    {
        $alvo = User::factory()->create(['email' => 'alvo@exemplo.pt', 'password' => 'Segredo123', 'suspenso_em' => now(), 'motivo_suspensao' => 'Spam']);

        $this->actingAs($this->admin())->post(route('admin.users.reativar', $alvo->id))->assertSessionHas('message', 'Conta reativada.');
        auth()->logout();

        $this->post(route('login'), ['email' => 'alvo@exemplo.pt', 'password' => 'Segredo123'])->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($alvo->fresh());
    }

    // ---------- Limites ----------

    public function test_admin_nao_suspende_a_si_proprio_nem_outro_admin(): void
    {
        $admin = $this->admin();
        $outroAdmin = $this->admin();

        $this->actingAs($admin)->post(route('admin.users.suspender', $admin->id), ['motivo' => 'Teste teste'])->assertForbidden();
        $this->actingAs($admin)->post(route('admin.users.suspender', $outroAdmin->id), ['motivo' => 'Teste teste'])->assertForbidden();
        $this->actingAs($admin)->delete(route('admin.users.anonimizar', $outroAdmin->id))->assertForbidden();
        $this->assertNull($outroAdmin->fresh()->suspenso_em);
    }

    public function test_quem_nao_e_admin_nao_gere_contas(): void
    {
        $moderador = User::factory()->create(['user_type' => User::USER_MODERATOR]);
        $alvo = User::factory()->create();

        $this->actingAs($moderador)->post(route('admin.users.suspender', $alvo->id), ['motivo' => 'Teste teste'])->assertForbidden();
        $this->actingAs(User::factory()->create())->delete(route('admin.users.anonimizar', $alvo->id))->assertForbidden();
    }

    public function test_nao_existem_rotas_para_criar_contas_nem_editar_dados_de_outros(): void
    {
        $alvo = User::factory()->create(['email' => 'alvo@exemplo.pt']);
        $admin = $this->admin();

        $this->actingAs($admin)->get('/admin/users/create')->assertNotFound();
        $this->actingAs($admin)->post('/admin/users', ['name' => 'X', 'email' => 'x@exemplo.pt', 'password' => 'Segredo123'])->assertStatus(405);
        $this->actingAs($admin)->put('/admin/users/' . $alvo->id, ['email' => 'roubado@exemplo.pt'])->assertStatus(405);
        $this->assertSame('alvo@exemplo.pt', $alvo->fresh()->email);
    }

    // ---------- Apoio ----------

    public function test_link_de_password_e_enviado_por_email_sem_o_admin_ver_a_password(): void
    {
        Notification::fake();
        $alvo = User::factory()->create();
        $passwordAntes = $alvo->password;

        $this->actingAs($this->admin())->post(route('admin.users.linkPassword', $alvo->id))
            ->assertSessionHas('message', 'Link para repor a password enviado por email.');

        Notification::assertSentTo($alvo, ResetPassword::class);
        $this->assertSame($passwordAntes, $alvo->fresh()->password);
        $this->assertDatabaseHas('registos_auditoria', ['acao' => 'utilizador.link_password']);
    }

    public function test_desativar_2fa(): void
    {
        $alvo = User::factory()->create();
        $alvo->forceFill(['two_factor_secret' => encrypt('S'), 'two_factor_recovery_codes' => encrypt('[]'), 'two_factor_confirmed_at' => now()])->save();

        $this->actingAs($this->admin())->delete(route('admin.users.desativar2fa', $alvo->id))->assertRedirect();

        $this->assertFalse($alvo->fresh()->hasEnabledTwoFactorAuthentication());
        $this->assertDatabaseHas('registos_auditoria', ['acao' => 'utilizador.2fa_desativado']);
    }

    // ---------- Apagar a pedido ----------

    public function test_apagar_a_pedido_tira_os_dados_pessoais_e_mantem_as_reviews(): void
    {
        $alvo = User::factory()->create(['name' => 'Rita Fonseca', 'email' => 'rita@exemplo.pt']);
        $estudio = DB::table('estudios')->insertGetId(['nome' => 'Rare', 'created_at' => now(), 'updated_at' => now()]);
        $jogo = DB::table('jogos')->insertGetId(['nome' => 'Banjo', 'estudio_id' => $estudio, 'data_lancamento' => '1998-06-29', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('reviews')->insert(['user_id' => $alvo->id, 'jogo_id' => $jogo, 'rating' => 5, 'comentario' => 'Um clássico', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('favoritos')->insert(['user_id' => $alvo->id, 'jogo_id' => $jogo, 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($this->admin())->delete(route('admin.users.anonimizar', $alvo->id))->assertRedirect();

        $depois = $alvo->fresh();
        $this->assertSame('Utilizador removido', $depois->name);
        $this->assertStringEndsWith('@gamecat.invalid', $depois->email);
        $this->assertNotNull($depois->anonimizado_em);
        $this->assertDatabaseMissing('favoritos', ['user_id' => $alvo->id]);
        $this->assertDatabaseHas('reviews', ['user_id' => $alvo->id, 'comentario' => 'Um clássico']);
        $this->assertDatabaseMissing('registos_auditoria', ['detalhes' => 'Rita Fonseca']);

        // Na ficha a review continua, sem link para um perfil que já não existe
        $this->actingAs(User::factory()->create())->get(route('jogos.show', $jogo))
            ->assertSee('Um clássico')
            ->assertSee('Utilizador removido')
            ->assertDontSee(route('users.perfil', $alvo->id), false);
        $this->get(route('users.perfil', $alvo->id))->assertNotFound();
    }

    // ---------- Página ----------

    public function test_lista_mostra_estado_e_acoes(): void
    {
        $admin = $this->admin();
        User::factory()->create(['name' => 'Suspenso Silva', 'suspenso_em' => now(), 'motivo_suspensao' => 'Spam repetido']);
        User::factory()->create(['name' => 'Normal Nunes']);

        $this->actingAs($admin)->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Spam repetido')
            ->assertSee('Suspender conta')
            ->assertSee('Reativar conta')
            ->assertSee('Enviar link de password')
            ->assertSee('Apagar conta (a pedido)');
    }

    public function test_lista_de_utilizadores_e_paginada_e_pesquisa_no_servidor(): void
    {
        $admin = $this->admin();
        User::factory()->count(55)->create();
        User::factory()->create(['name' => 'Zacarias Único']);

        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk()->assertSee('57 contas')->assertSee('pager', false);
        $this->actingAs($admin)->get(route('admin.users.index', ['search' => 'zacar']))
            ->assertOk()->assertSee('Zacarias Único')->assertSee('1 conta');
    }
}
