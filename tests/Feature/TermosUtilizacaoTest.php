<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\ContaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Termos de Utilização: página, aceitação expressa no registo (com data
 * guardada), aviso no login com a Google e separação da Política de Privacidade.
 */
class TermosUtilizacaoTest extends TestCase
{
    use RefreshDatabase;

    protected function dadosRegisto(array $extra = []): array
    {
        return [
            'name' => 'Nova Pessoa', 'email' => 'nova@exemplo.com',
            'password' => 'password123', 'password_confirmation' => 'password123',
            'termos' => '1',
            ...$this->camposAntiBot(),
            ...$extra,
        ];
    }

    public function test_registo_sem_aceitar_os_termos_e_recusado(): void
    {
        $dados = $this->dadosRegisto();
        unset($dados['termos']);

        $this->post(route('register.store'), $dados)->assertSessionHasErrors('termos');
        $this->assertDatabaseMissing('users', ['email' => 'nova@exemplo.com']);
    }

    public function test_registo_guarda_a_data_de_aceitacao_dos_termos(): void
    {
        $this->post(route('register.store'), $this->dadosRegisto());

        $this->assertNotNull(User::where('email', 'nova@exemplo.com')->value('termos_aceites_em'));
    }

    public function test_conta_nova_pela_google_guarda_a_aceitacao(): void
    {
        $user = app(ContaService::class)->contaDaGoogle('google@exemplo.com', 'Ana');

        $this->assertNotNull($user->fresh()->termos_aceites_em);
    }

    public function test_formularios_mostram_a_aceitacao(): void
    {
        $this->get(route('register'))
            ->assertSee('name="termos"', false)
            ->assertSee(route('termos'), false)
            ->assertSee(route('privacidade'), false);

        $this->get(route('login'))->assertSee('Ao continuar com a Google, aceitas os');
    }

    public function test_pagina_de_termos_tem_as_seccoes_principais(): void
    {
        $this->get(route('termos'))
            ->assertOk()
            ->assertSee('Termos de')
            ->assertSee('Última atualização: 3 de outubro de 2026')
            ->assertSee('não é afiliado, patrocinado nem aprovado por nenhum fabricante')
            ->assertSee('Regras de utilização')
            ->assertSee('O teu conteúdo')
            ->assertSee('60 pedidos por minuto')
            ->assertSee('dolo ou culpa grave')
            ->assertSee('Lei n.º 144/2015')
            ->assertSee(route('privacidade'), false);
    }

    public function test_email_de_contacto_aparece_quando_configurado(): void
    {
        config(['legal.contacto_email' => 'contacto@xboxcrm.test']);

        $this->get(route('termos'))->assertSee('contacto@xboxcrm.test');
    }

    public function test_rodape_tem_termos_e_privacidade_separados(): void
    {
        $this->get(route('home'))
            ->assertSee('Termos de Utilização')
            ->assertSee(route('privacidade'), false);
    }

    public function test_exportacao_de_dados_inclui_a_aceitacao_dos_termos(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['termos_aceites_em' => now()])->save();

        $this->actingAs($user)->get(route('profile.dados'))->assertJsonStructure(['conta' => ['termos_aceites_em']]);
        $this->assertNotNull($this->actingAs($user)->get(route('profile.dados'))->json('conta.termos_aceites_em'));
    }
}
