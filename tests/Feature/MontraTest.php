<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Montra da página inicial e mosaicos de capas nos estúdios:
 * as imagens dos jogos aparecem quando existem e nada parte quando faltam.
 */
class MontraTest extends TestCase
{
    use RefreshDatabase;

    protected function criarJogo(string $nome, ?string $capa): void
    {
        $estudioId = DB::table('estudios')->insertGetId(['nome' => 'Estúdio ' . $nome, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('jogos')->insert([
            'nome' => $nome, 'data_lancamento' => '2020-01-01', 'estudio_id' => $estudioId,
            'capa' => $capa, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_inicio_mostra_a_montra_com_os_jogos_com_capa(): void
    {
        $this->criarJogo('Halo Infinite', 'jogos/halo.jpg');
        $this->criarJogo('Sem Capa', null);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('data-montra', false)
            ->assertSee('storage/jogos/halo.jpg', false);
    }

    public function test_inicio_sem_jogos_nao_mostra_a_montra(): void
    {
        $this->get(route('home'))->assertOk()->assertDontSee('data-montra', false);
    }

    public function test_estudios_mostram_as_capas_dos_seus_jogos(): void
    {
        $this->criarJogo('Forza Horizon 5', 'jogos/forza.jpg');

        $this->get(route('estudios.index'))
            ->assertOk()
            ->assertSee('mosaico', false)
            ->assertSee('storage/jogos/forza.jpg', false);
    }
}
