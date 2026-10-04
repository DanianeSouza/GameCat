<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Descrição dos jogos (campo opcional, mostrado na ficha do jogo).
 */
class JogoDescricaoTest extends TestCase
{
    use RefreshDatabase;

    protected function criarEstudio(): int
    {
        return DB::table('estudios')->insertGetId([
            'nome' => 'Estúdio Teste',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_admin_cria_jogo_com_descricao_e_ela_aparece_na_ficha(): void
    {
        $admin = User::factory()->create(['user_type' => User::USER_ADMIN]);
        $estudioId = $this->criarEstudio();

        $this->actingAs($admin)->post(route('jogos.store'), [
            'nome' => 'Jogo com História',
            'descricao' => 'Uma aventura por ilhas flutuantes.',
            'data_lancamento' => '2024-05-01',
            'estudio_id' => $estudioId,
        ]);

        $jogoId = DB::table('jogos')->where('nome', 'Jogo com História')->value('id');
        $this->assertNotNull($jogoId);

        $this->get(route('jogos.show', $jogoId))
            ->assertOk()
            ->assertSee('Uma aventura por ilhas flutuantes.')
            ->assertSee('Estúdio Teste');
    }

    public function test_descricao_com_mais_de_2000_caracteres_e_rejeitada(): void
    {
        $admin = User::factory()->create(['user_type' => User::USER_ADMIN]);
        $estudioId = $this->criarEstudio();

        $response = $this->actingAs($admin)->post(route('jogos.store'), [
            'nome' => 'Jogo Longo',
            'descricao' => Str::repeat('a', 2001),
            'data_lancamento' => '2024-05-01',
            'estudio_id' => $estudioId,
        ]);

        $response->assertSessionHasErrors('descricao');
        $this->assertDatabaseMissing('jogos', ['nome' => 'Jogo Longo']);
    }
}
