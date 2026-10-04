<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Localização dos estúdios (campo opcional no formulário de estúdio).
 */
class EstudioLocalizacaoTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_cria_estudio_com_localizacao(): void
    {
        $admin = User::factory()->create(['user_type' => User::USER_ADMIN]);

        $this->actingAs($admin)->post(route('estudios.store'), [
            'nome' => 'Rare',
            'localizacao' => 'Twycross, Reino Unido',
        ]);

        $this->assertDatabaseHas('estudios', ['nome' => 'Rare', 'localizacao' => 'Twycross, Reino Unido']);
    }

    public function test_localizacao_e_opcional(): void
    {
        $admin = User::factory()->create(['user_type' => User::USER_ADMIN]);

        $response = $this->actingAs($admin)->post(route('estudios.store'), ['nome' => 'Mojang Studios']);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('estudios', ['nome' => 'Mojang Studios', 'localizacao' => null]);
    }

    public function test_localizacao_com_mais_de_120_caracteres_e_rejeitada(): void
    {
        $admin = User::factory()->create(['user_type' => User::USER_ADMIN]);

        $response = $this->actingAs($admin)->post(route('estudios.store'), [
            'nome' => 'Rare',
            'localizacao' => Str::repeat('a', 121),
        ]);

        $response->assertSessionHasErrors('localizacao');
        $this->assertDatabaseCount('estudios', 0);
    }

    public function test_lista_de_estudios_mostra_a_localizacao(): void
    {
        DB::table('estudios')->insert([
            'nome' => 'Ninja Theory',
            'localizacao' => 'Cambridge, Reino Unido',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->get(route('estudios.index'))->assertOk()->assertSee('Cambridge, Reino Unido');
    }
}
