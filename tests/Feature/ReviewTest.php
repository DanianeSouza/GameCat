<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    protected function criarJogo(): int
    {
        $estudioId = DB::table('estudios')->insertGetId([
            'nome' => 'Estúdio Teste',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return DB::table('jogos')->insertGetId([
            'nome' => 'Jogo Teste',
            'data_lancamento' => '2024-01-01',
            'estudio_id' => $estudioId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_visitante_e_redirecionado_ao_tentar_deixar_review(): void
    {
        $jogoId = $this->criarJogo();

        $response = $this->post(route('reviews.store', $jogoId), ['rating' => 5]);

        $response->assertRedirect(route('login'));
    }

    public function test_utilizador_consegue_deixar_uma_review(): void
    {
        $jogoId = $this->criarJogo();
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('reviews.store', $jogoId), [
            'rating' => 4,
            'comentario' => 'Muito bom!',
        ]);

        $this->assertDatabaseHas('reviews', [
            'jogo_id' => $jogoId,
            'user_id' => $user->id,
            'rating' => 4,
        ]);
    }

    public function test_segunda_review_do_mesmo_utilizador_atualiza_em_vez_de_duplicar(): void
    {
        $jogoId = $this->criarJogo();
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('reviews.store', $jogoId), ['rating' => 3]);
        $this->actingAs($user)->post(route('reviews.store', $jogoId), ['rating' => 5]);

        $this->assertEquals(
            1,
            DB::table('reviews')->where('jogo_id', $jogoId)->where('user_id', $user->id)->count()
        );
        $this->assertDatabaseHas('reviews', ['jogo_id' => $jogoId, 'user_id' => $user->id, 'rating' => 5]);
    }

    public function test_utilizador_nao_consegue_apagar_review_de_outra_pessoa(): void
    {
        $jogoId = $this->criarJogo();
        $dono = User::factory()->create();
        $outro = User::factory()->create();

        $reviewId = DB::table('reviews')->insertGetId([
            'jogo_id' => $jogoId,
            'user_id' => $dono->id,
            'rating' => 5,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($outro)->delete(route('reviews.destroy', $reviewId));

        $response->assertStatus(403);
        $this->assertDatabaseHas('reviews', ['id' => $reviewId]);
    }

    public function test_rating_fora_do_intervalo_e_rejeitado(): void
    {
        $jogoId = $this->criarJogo();
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('reviews.store', $jogoId), [
            'rating' => 9,
        ]);

        $response->assertSessionHasErrors('rating');
    }
}
