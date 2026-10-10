<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\ConfirmarNovaPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Tests\TestCase;

/**
 * Provas de que os problemas de gravidade média da auditoria foram
 * corrigidos (M1 a M7).
 */
class CorrecoesAuditoriaMediaTest extends TestCase
{
    use RefreshDatabase;

    protected function criarJogo(): int
    {
        $estudioId = DB::table('estudios')->insertGetId(['nome' => 'Rare', 'created_at' => now(), 'updated_at' => now()]);

        return DB::table('jogos')->insertGetId([
            'nome' => 'Sea of Thieves',
            'data_lancamento' => '2018-03-20',
            'estudio_id' => $estudioId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** Imagem PNG real de 1x1 (não precisa da extensão GD). */
    protected function imagemPng(): UploadedFile
    {
        $caminho = tempnam(sys_get_temp_dir(), 'img');
        file_put_contents($caminho, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));

        return new UploadedFile($caminho, 'foto.png', 'image/png', null, true);
    }

    // ---------- M4: redirecionamento aberto ----------

    public function test_confirmar_password_ignora_endereco_de_outro_site(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->withHeader('referer', 'https://site-malicioso.example/phishing')
            ->get(route('password.confirm.redirect'));

        $this->assertEquals(route('profile.edit'), session('url.intended'));
    }

    public function test_confirmar_password_mantem_pagina_do_proprio_site(): void
    {
        $user = User::factory()->create();
        $pagina = route('profile.edit') . '#seguranca';

        $this->actingAs($user)->withHeader('referer', $pagina)->get(route('password.confirm.redirect'));

        $this->assertEquals($pagina, session('url.intended'));
    }

    // ---------- M2: jogo inexistente ----------

    public function test_favoritar_jogo_inexistente_da_404(): void
    {
        $this->actingAs(User::factory()->create())->post(route('favoritos.toggle', 99999))->assertNotFound();
    }

    public function test_avaliar_jogo_inexistente_da_404(): void
    {
        $this->actingAs(User::factory()->create())->post(route('reviews.store', 99999), ['rating' => 5])->assertNotFound();
    }

    // ---------- M1 e M3: galeria ----------

    public function test_galeria_recusa_mais_de_10_imagens_por_envio(): void
    {
        Storage::fake(config('filesystems.default'));
        $jogoId = $this->criarJogo();
        $imagens = array_map(fn () => $this->imagemPng(), range(1, 11));

        $this->actingAs(User::factory()->create(['user_type' => User::USER_ADMIN]))
            ->post(route('imagens.store', $jogoId), ['imagens' => $imagens])
            ->assertSessionHasErrors('imagens');

        $this->assertDatabaseCount('imagens_jogo', 0);
    }

    public function test_alteracoes_na_galeria_ficam_na_auditoria(): void
    {
        Storage::fake(config('filesystems.default'));
        $jogoId = $this->criarJogo();
        $user = User::factory()->create(['user_type' => User::USER_ADMIN]);

        $this->actingAs($user)->post(route('imagens.store', $jogoId), ['imagens' => [$this->imagemPng()]]);
        $imagemId = DB::table('imagens_jogo')->value('id');
        $this->actingAs($user)->delete(route('imagens.destroy', $imagemId));

        $this->assertDatabaseHas('registos_auditoria', ['acao' => 'galeria.imagens_adicionadas', 'user_id' => $user->id]);
        $this->assertDatabaseHas('registos_auditoria', ['acao' => 'galeria.imagem_removida', 'user_id' => $user->id]);
    }

    // ---------- M6: tokens da API ----------

    public function test_tokens_da_api_expiram(): void
    {
        $this->assertNotNull(config('sanctum.expiration'));
    }

    public function test_mudar_a_password_apaga_os_tokens_da_api(): void
    {
        $user = User::factory()->create();
        $user->createToken('telemovel');

        Notification::fake();

        // A nova password só vale depois de confirmada no link do email
        $this->actingAs($user)->post(route('password.alterar'), [
            'current_password' => 'password',
            'password' => 'NovaPassword123',
            'password_confirmation' => 'NovaPassword123',
        ]);
        $this->assertDatabaseCount('personal_access_tokens', 1);

        $codigo = null;
        Notification::assertSentTo($user, ConfirmarNovaPasswordNotification::class, function ($notificacao) use (&$codigo, $user) {
            $codigo = basename(parse_url($notificacao->toMail($user)->actionUrl, PHP_URL_PATH));

            return true;
        });
        $this->post(route('password.alterar.aplicar', $codigo));

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    // ---------- M7: falha no envio de emails ----------

    public function test_criar_jogo_nao_da_erro_500_se_o_email_falhar(): void
    {
        $admin = User::factory()->create(['user_type' => User::USER_ADMIN]);
        $seguidor = User::factory()->create();
        $estudioId = DB::table('estudios')->insertGetId(['nome' => 'Rare', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('seguidores_estudio')->insert(['user_id' => $seguidor->id, 'estudio_id' => $estudioId, 'created_at' => now(), 'updated_at' => now()]);

        Notification::shouldReceive('send')->andThrow(new \RuntimeException('Servidor de email em baixo'));

        $this->actingAs($admin)->post(route('jogos.store'), [
            'nome' => 'Jogo Novo',
            'data_lancamento' => '2026-01-01',
            'estudio_id' => $estudioId,
        ])->assertRedirect(route('jogos.porEstudio', $estudioId));

        $this->assertDatabaseHas('jogos', ['nome' => 'Jogo Novo']);
        $this->assertDatabaseHas('registos_auditoria', ['acao' => 'jogo.criado']);
    }

    // ---------- M5: login com a Google ----------

    protected function simularGoogle(string $email, bool $verificado = true): void
    {
        $googleUser = (new GoogleUser)->map(['email' => $email, 'name' => 'Pessoa Google'])
            ->setRaw(['email' => $email, 'email_verified' => $verificado]);

        $driver = \Mockery::mock();
        $driver->shouldReceive('user')->andReturn($googleUser);
        Socialite::shouldReceive('driver')->with('google')->andReturn($driver);
    }

    public function test_cancelar_login_google_volta_ao_login_sem_erro_500(): void
    {
        $driver = \Mockery::mock();
        $driver->shouldReceive('user')->andThrow(new \Exception('access_denied'));
        Socialite::shouldReceive('driver')->with('google')->andReturn($driver);

        $this->get(route('auth.google.callback'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_login_google_protege_contra_pre_sequestro_de_conta(): void
    {
        // O "atacante" registou-se com o email da vítima, sem o confirmar
        $conta = User::factory()->unverified()->create(['email' => 'vitima@gmail.com', 'password' => Hash::make('password-do-atacante')]);
        $this->simularGoogle('vitima@gmail.com');

        $this->get(route('auth.google.callback'))->assertRedirect(route('dashboard'));

        $conta->refresh();
        $this->assertNotNull($conta->email_verified_at);
        $this->assertFalse(Hash::check('password-do-atacante', $conta->password));
    }

    public function test_login_google_recusa_email_nao_verificado(): void
    {
        $this->simularGoogle('alguem@gmail.com', verificado: false);

        $this->get(route('auth.google.callback'))->assertRedirect(route('login'));
        $this->assertDatabaseMissing('users', ['email' => 'alguem@gmail.com']);
    }
}
