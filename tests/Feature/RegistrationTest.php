<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\TentativaRegistoNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_e_possivel_registar_uma_conta_nova(): void
    {
        $this->post(route('register'), [
            'name' => 'Nova Utilizadora',
            'email' => 'nova@exemplo.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'termos' => '1',
            ...$this->camposAntiBot(),
        ]);

        $this->assertDatabaseHas('users', ['email' => 'nova@exemplo.com']);
        $this->assertAuthenticated();
    }

    public function test_email_repetido_nao_cria_conta_nem_diz_que_ja_existe(): void
    {
        Notification::fake();
        $dono = User::factory()->create(['email' => 'ja-existe@exemplo.com']);

        $response = $this->from(route('register'))->post(route('register'), [
            'name' => 'Outra Pessoa',
            'email' => 'JA-existe@exemplo.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'termos' => '1',
            ...$this->camposAntiBot(),
        ]);

        // Mesma mensagem de uma conta nova; nada criado; o dono é avisado por email
        $response->assertRedirect(route('registo.enviado'))->assertSessionHasNoErrors();
        $this->get(route('registo.enviado'))->assertSee('Enviámos um link de confirmação para o teu email.');
        $this->assertSame(1, User::whereRaw('lower(email) = ?', ['ja-existe@exemplo.com'])->count());
        $this->assertGuest();
        Notification::assertSentTo($dono, TentativaRegistoNotification::class);
    }

    public function test_email_repetido_com_erros_no_formulario_mostra_so_os_erros(): void
    {
        User::factory()->create(['email' => 'ja-existe@exemplo.com']);

        $this->from(route('register'))->post(route('register'), [
            'name' => 'Outra Pessoa',
            'email' => 'ja-existe@exemplo.com',
            'password' => 'curta',
            'password_confirmation' => 'curta',
            'termos' => '1',
            ...$this->camposAntiBot(),
        ])->assertSessionHasErrors('password')->assertSessionDoesntHaveErrors('email');
    }

    public function test_conta_nova_fica_por_verificar_e_nao_acede_ao_dashboard(): void
    {
        $this->post(route('register'), [
            'name' => 'Nova Utilizadora',
            'email' => 'nova2@exemplo.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'termos' => '1',
            ...$this->camposAntiBot(),
        ]);

        $user = User::where('email', 'nova2@exemplo.com')->first();
        $this->assertNull($user->email_verified_at);

        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('verification.notice'));
    }
}
