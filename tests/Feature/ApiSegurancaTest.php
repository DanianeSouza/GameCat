<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

/**
 * Segurança da API REST (problemas A1, A2 e A3 da auditoria).
 */
class ApiSegurancaTest extends TestCase
{
    use RefreshDatabase;

    /** Cria um utilizador com 2FA ativo e devolve [utilizador, segredo]. */
    protected function utilizadorCom2fa(): array
    {
        $segredo = (new Google2FA)->generateSecretKey();
        $user = User::factory()->create();
        $user->forceFill([
            'two_factor_secret' => encrypt($segredo),
            'two_factor_recovery_codes' => encrypt(json_encode(['codigo-recuperacao-1', 'codigo-recuperacao-2'])),
            'two_factor_confirmed_at' => now(),
        ])->save();

        return [$user, $segredo];
    }

    public function test_api_me_nao_expoe_segredos_do_2fa_nem_password(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['two_factor_secret' => encrypt('SEGREDO'), 'two_factor_recovery_codes' => encrypt('[]')])->save();
        $token = $user->createToken('teste')->plainTextToken;

        $resposta = $this->withToken($token)->getJson('/api/me');

        $resposta->assertOk()
            ->assertJsonPath('email', $user->email)
            ->assertJsonMissingPath('two_factor_secret')
            ->assertJsonMissingPath('two_factor_recovery_codes')
            ->assertJsonMissingPath('password');
    }

    public function test_respostas_da_api_levam_os_cabecalhos_de_seguranca(): void
    {
        $this->getJson('/api/jogos')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    }

    public function test_login_api_com_credenciais_certas_devolve_token(): void
    {
        $user = User::factory()->create();

        $resposta = $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password']);

        $resposta->assertOk()->assertJsonStructure(['token', 'user' => ['id', 'name', 'email']]);
        $this->assertArrayNotHasKey('two_factor_secret', $resposta->json('user'));
    }

    public function test_login_api_recusa_email_por_confirmar(): void
    {
        $user = User::factory()->unverified()->create();

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])
            ->assertStatus(403);
    }

    public function test_login_api_com_2fa_exige_o_codigo(): void
    {
        [$user] = $this->utilizadorCom2fa();

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('code');

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_login_api_com_2fa_recusa_codigo_errado(): void
    {
        [$user] = $this->utilizadorCom2fa();

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password', 'code' => '000000'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('code');
    }

    public function test_login_api_com_2fa_aceita_codigo_certo(): void
    {
        [$user, $segredo] = $this->utilizadorCom2fa();
        $codigo = (new Google2FA)->getCurrentOtp($segredo);

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password', 'code' => $codigo])
            ->assertOk()
            ->assertJsonStructure(['token']);
    }

    public function test_codigo_de_recuperacao_so_funciona_uma_vez(): void
    {
        [$user] = $this->utilizadorCom2fa();
        $dados = ['email' => $user->email, 'password' => 'password', 'recovery_code' => 'codigo-recuperacao-1'];

        $this->postJson('/api/login', $dados)->assertOk();
        $this->postJson('/api/login', $dados)->assertStatus(422)->assertJsonValidationErrors('recovery_code');
    }

    public function test_login_api_bloqueia_ao_fim_de_5_tentativas(): void
    {
        $user = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/login', ['email' => $user->email, 'password' => 'errada'])->assertStatus(422);
        }

        // 6.ª tentativa, mesmo com a password certa: bloqueada
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])->assertStatus(429);
    }
}
