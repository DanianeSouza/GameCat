<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    public function test_nao_deixa_registar_duas_contas_com_o_mesmo_email(): void
    {
        User::factory()->create(['email' => 'ja-existe@exemplo.com']);

        $response = $this->from(route('register'))->post(route('register'), [
            'name' => 'Outra Pessoa',
            'email' => 'ja-existe@exemplo.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'termos' => '1',
            ...$this->camposAntiBot(),
        ]);

        $response->assertSessionHasErrors('email');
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
