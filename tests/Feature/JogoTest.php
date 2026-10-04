<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class JogoTest extends TestCase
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

    protected function criarJogo(int $estudioId, string $nome = 'Jogo Teste'): int
    {
        return DB::table('jogos')->insertGetId([
            'nome' => $nome,
            'data_lancamento' => '2024-01-01',
            'estudio_id' => $estudioId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_ver_detalhes_de_jogo_inexistente_da_404(): void
    {
        $response = $this->get(route('jogos.show', 99999));

        $response->assertStatus(404);
    }

    public function test_ver_jogos_de_estudio_inexistente_da_404(): void
    {
        $response = $this->get(route('jogos.porEstudio', 99999));

        $response->assertStatus(404);
    }

    public function test_utilizador_normal_nao_pode_editar_um_jogo(): void
    {
        $estudioId = $this->criarEstudio();
        $jogoId = $this->criarJogo($estudioId);
        $user = User::factory()->create(['user_type' => User::USER_NORMAL]);

        $this->actingAs($user)->get(route('jogos.edit', $jogoId))->assertForbidden();
        $this->actingAs($user)->put(route('jogos.update', $jogoId), [
            'nome' => 'Jogo Editado',
            'data_lancamento' => '2024-01-01',
            'estudio_id' => $estudioId,
        ])->assertForbidden();

        $this->assertDatabaseMissing('jogos', ['id' => $jogoId, 'nome' => 'Jogo Editado']);
        $this->actingAs($user)->get(route('jogos.show', $jogoId))->assertDontSee(route('jogos.edit', $jogoId));
    }

    public function test_admin_consegue_editar_um_jogo(): void
    {
        $estudioId = $this->criarEstudio();
        $jogoId = $this->criarJogo($estudioId);
        $admin = User::factory()->create(['user_type' => User::USER_ADMIN]);

        $this->actingAs($admin)->put(route('jogos.update', $jogoId), [
            'nome' => 'Jogo Editado',
            'data_lancamento' => '2024-01-01',
            'estudio_id' => $estudioId,
        ]);

        $this->assertDatabaseHas('jogos', ['id' => $jogoId, 'nome' => 'Jogo Editado']);
    }

    public function test_utilizador_normal_nao_pode_apagar_um_jogo(): void
    {
        $estudioId = $this->criarEstudio();
        $jogoId = $this->criarJogo($estudioId);
        $user = User::factory()->create(['user_type' => User::USER_NORMAL]);

        $response = $this->actingAs($user)->delete(route('jogos.destroy', $jogoId));

        $response->assertStatus(403);
        $this->assertDatabaseHas('jogos', ['id' => $jogoId]);
    }

    public function test_plataforma_inexistente_e_rejeitada(): void
    {
        $estudioId = $this->criarEstudio();
        $admin = User::factory()->create(['user_type' => User::USER_ADMIN]);

        $response = $this->actingAs($admin)->post(route('jogos.store'), [
            'nome' => 'Jogo Novo',
            'data_lancamento' => '2024-01-01',
            'estudio_id' => $estudioId,
            'plataformas' => [999999],
        ]);

        $response->assertSessionHasErrors('plataformas.0');
        $this->assertDatabaseMissing('jogos', ['nome' => 'Jogo Novo']);
    }

    public function test_jogo_fica_com_as_plataformas_escolhidas_e_a_edicao_substitui_as(): void
    {
        $estudioId = $this->criarEstudio();
        $admin = User::factory()->create(['user_type' => User::USER_ADMIN]);
        $ps5 = DB::table('plataformas')->where('slug', 'playstation5')->value('id');
        $pc = DB::table('plataformas')->where('slug', 'pc')->value('id');
        $switch = DB::table('plataformas')->where('slug', 'nintendo-switch')->value('id');

        $this->actingAs($admin)->post(route('jogos.store'), [
            'nome' => 'Multiplataforma', 'data_lancamento' => '2024-01-01', 'estudio_id' => $estudioId,
            'plataformas' => [$ps5, $pc],
        ]);
        $jogoId = DB::table('jogos')->where('nome', 'Multiplataforma')->value('id');
        $this->assertEqualsCanonicalizing([$ps5, $pc], DB::table('jogo_plataforma')->where('jogo_id', $jogoId)->pluck('plataforma_id')->all());

        $this->actingAs($admin)->put(route('jogos.update', $jogoId), [
            'nome' => 'Multiplataforma', 'data_lancamento' => '2024-01-01', 'estudio_id' => $estudioId,
            'plataformas' => [$switch],
        ]);
        $this->assertSame([$switch], DB::table('jogo_plataforma')->where('jogo_id', $jogoId)->pluck('plataforma_id')->all());
    }

    public function test_criar_jogo_com_dados_validos(): void
    {
        $estudioId = $this->criarEstudio();
        $admin = User::factory()->create(['user_type' => User::USER_ADMIN]);

        $this->actingAs($admin)->post(route('jogos.store'), [
            'nome' => 'Jogo Novo',
            'data_lancamento' => '2024-01-01',
            'estudio_id' => $estudioId,
        ]);

        $this->assertDatabaseHas('jogos', ['nome' => 'Jogo Novo', 'estudio_id' => $estudioId]);
    }
}
