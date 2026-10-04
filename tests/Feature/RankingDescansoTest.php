<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Ranking dos jogos da zona de descanso (Gato corredor e Mira). */
class RankingDescansoTest extends TestCase
{
    use RefreshDatabase;

    /** Uma partida "a sério": começa no servidor, passa o tempo, envia a pontuação. */
    private function jogar(User $user, string $jogo, int $pontos, int $segundos = 60)
    {
        $this->actingAs($user)->postJson(route('descanso.partida'), ['jogo' => $jogo])->assertNoContent();
        $this->travel($segundos)->seconds();

        return $this->actingAs($user)->postJson(route('descanso.pontuacao'), ['jogo' => $jogo, 'pontos' => $pontos]);
    }

    public function test_guarda_pontuacao_e_mostra_o_melhor_de_cada_pessoa(): void
    {
        $ana = User::factory()->create(['name' => 'Ana']);
        $rui = User::factory()->create(['name' => 'Rui']);

        $this->jogar($ana, 'corredor', 300)->assertOk();
        $this->jogar($ana, 'corredor', 900)->assertOk();
        $resposta = $this->jogar($rui, 'corredor', 500)->assertOk();

        $resposta->assertJsonPath('top.0.nome', 'Ana')
            ->assertJsonPath('top.0.pontos', 900)
            ->assertJsonPath('top.1.nome', 'Rui')
            ->assertJsonPath('top.1.eu', true)
            ->assertJsonPath('meu', 500)
            ->assertJsonPath('posicao', 2)
            ->assertJsonCount(2, 'top'); // a Ana aparece uma vez só, com o melhor

        // Cada jogo tem o seu ranking
        $this->actingAs($rui)->getJson(route('descanso.ranking', 'mira'))->assertJsonCount(0, 'top')->assertJsonPath('meu', null);
    }

    public function test_recusa_jogos_e_pontuacoes_invalidos(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson(route('descanso.pontuacao'), ['jogo' => 'pong', 'pontos' => 10])->assertStatus(422);
        $this->actingAs($user)->postJson(route('descanso.pontuacao'), ['jogo' => 'mira', 'pontos' => 99999999])->assertStatus(422);
        $this->actingAs($user)->postJson(route('descanso.pontuacao'), ['jogo' => 'mira', 'pontos' => -5])->assertStatus(422);
        $this->actingAs($user)->getJson(route('descanso.ranking', 'inventado'))->assertNotFound();
        $this->assertDatabaseCount('pontuacoes', 0);
    }

    public function test_recusa_pontuacoes_que_nao_cabem_no_tempo_jogado(): void
    {
        $user = User::factory()->create();

        // Sem início de partida no servidor (pedido feito à mão)
        $this->actingAs($user)->postJson(route('descanso.pontuacao'), ['jogo' => 'corredor', 'pontos' => 100])->assertStatus(422);
        // 5 000 pontos do gato em 10 segundos é impossível (máx. ~150 por segundo)
        $this->jogar($user, 'corredor', 5000, 10)->assertStatus(422);
        // A Mira dura 30 segundos: acabar em 5 não conta
        $this->jogar($user, 'mira', 300, 5)->assertStatus(422);
        // Cada início só serve para uma pontuação
        $this->jogar($user, 'mira', 3000, 31)->assertOk();
        $this->actingAs($user)->postJson(route('descanso.pontuacao'), ['jogo' => 'mira', 'pontos' => 3000])->assertStatus(422);

        $this->assertDatabaseCount('pontuacoes', 1);
    }

    public function test_ranking_so_com_sessao(): void
    {
        $this->assertContains($this->postJson(route('descanso.pontuacao'), ['jogo' => 'mira', 'pontos' => 10])->status(), [401, 302]);
        $this->assertDatabaseCount('pontuacoes', 0);
        $this->get(route('descanso'))->assertDontSee('data-ranking=', false);

        $this->actingAs(User::factory()->create())->get(route('descanso'))
            ->assertSee('data-ranking="corredor"', false)
            ->assertSee('data-ranking="mira"', false)
            ->assertSee('&quot;progressivo&quot;:true', false)
            ->assertSee('data-som', false);
    }
}
