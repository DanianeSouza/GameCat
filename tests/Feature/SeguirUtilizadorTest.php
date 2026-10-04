<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Botão "Seguir" no perfil público de um utilizador.
 */
class SeguirUtilizadorTest extends TestCase
{
    use RefreshDatabase;

    public function test_utilizador_consegue_seguir_outro(): void
    {
        $eu = User::factory()->create();
        $outro = User::factory()->create();

        $this->actingAs($eu)->post(route('users.seguir', $outro->id));

        $this->assertDatabaseHas('seguidores_utilizador', ['seguidor_id' => $eu->id, 'seguido_id' => $outro->id]);
    }

    public function test_seguir_duas_vezes_deixa_de_seguir(): void
    {
        $eu = User::factory()->create();
        $outro = User::factory()->create();

        $this->actingAs($eu)->post(route('users.seguir', $outro->id));
        $this->actingAs($eu)->post(route('users.seguir', $outro->id));

        $this->assertDatabaseMissing('seguidores_utilizador', ['seguidor_id' => $eu->id, 'seguido_id' => $outro->id]);
    }

    public function test_nao_e_possivel_seguir_a_si_proprio(): void
    {
        $eu = User::factory()->create();

        $this->actingAs($eu)->post(route('users.seguir', $eu->id));

        $this->assertDatabaseCount('seguidores_utilizador', 0);
    }

    public function test_seguir_utilizador_inexistente_da_404(): void
    {
        $eu = User::factory()->create();

        $this->actingAs($eu)->post(route('users.seguir', 99999))->assertStatus(404);
    }

    public function test_visitante_e_redirecionado_ao_tentar_seguir(): void
    {
        $outro = User::factory()->create();

        $this->post(route('users.seguir', $outro->id))->assertRedirect(route('login'));
    }

    public function test_perfil_publico_mostra_numero_de_seguidores(): void
    {
        $eu = User::factory()->create();
        $outro = User::factory()->create(['name' => 'Rita Lopes']);
        $this->actingAs($eu)->post(route('users.seguir', $outro->id));

        $response = $this->actingAs($eu)->get(route('users.perfil', $outro->id));

        $response->assertOk();
        $response->assertSee('Rita Lopes');
        $response->assertSeeText('1 seguidor');
        $response->assertSeeText('A Seguir');
    }
}
