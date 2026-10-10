<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * Confirmação do email: o link leva à página "Email confirmado" (que trata
 * dos separadores) e a página de espera consegue saber quando o link foi aberto.
 */
class VerificacaoEmailTest extends TestCase
{
    use RefreshDatabase;

    public function test_link_do_email_confirma_e_leva_a_pagina_email_confirmado(): void
    {
        $user = User::factory()->unverified()->create();
        $link = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1($user->email)]);

        $this->actingAs($user)->get($link)->assertRedirect(route('email.confirmado'));
        $this->assertTrue($user->fresh()->hasVerifiedEmail());

        $this->actingAs($user->fresh())->get(route('email.confirmado'))
            ->assertOk()
            ->assertSee('data-email-confirmado', false)
            ->assertSee(route('dashboard'));
    }

    public function test_pagina_de_espera_sabe_quando_o_email_foi_confirmado(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get(route('verification.notice'))->assertSee('data-aguarda-verificacao', false);
        $this->actingAs($user)->getJson(route('email.estado'))->assertExactJson(['verificado' => false]);

        $user->markEmailAsVerified();
        $this->actingAs($user)->getJson(route('email.estado'))->assertExactJson(['verificado' => true]);
    }

    public function test_estado_e_confirmado_exigem_sessao(): void
    {
        $this->get(route('email.estado'))->assertRedirect(route('login'));
        $this->get(route('email.confirmado'))->assertRedirect(route('login'));
    }
}
