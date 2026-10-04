<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** php artisan imagens:limpar-orfas: só apaga o que ninguém usa, e só com confirmação. */
class LimparImagensOrfasTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(config('filesystems.default'));

        $estudio = DB::table('estudios')->insertGetId(['nome' => 'Rare', 'logo' => 'estudios/rare.png', 'created_at' => now(), 'updated_at' => now()]);
        $jogo = DB::table('jogos')->insertGetId([
            'nome' => 'Sea of Thieves', 'data_lancamento' => '2018-03-20', 'estudio_id' => $estudio,
            'capa' => 'jogos/capa.jpg', 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('imagens_jogo')->insert(['jogo_id' => $jogo, 'caminho' => 'jogos/galeria/s1.jpg', 'created_at' => now(), 'updated_at' => now()]);
        User::factory()->create(['avatar' => 'avatars/ana.jpg']);

        // Em uso
        foreach (['jogos/capa.jpg', 'jogos/mini/capa.webp', 'jogos/galeria/s1.jpg', 'estudios/rare.png', 'avatars/ana.jpg'] as $f) {
            Storage::put($f, 'x');
        }
        // Órfãs
        foreach (['jogos/antiga.jpg', 'jogos/mini/antiga.webp', 'jogos/galeria/velha.jpg', 'avatars/apagado.jpg'] as $f) {
            Storage::put($f, 'x');
        }
    }

    public function test_apaga_so_as_orfas_depois_de_confirmar(): void
    {
        $this->artisan('imagens:limpar-orfas')
            ->expectsOutputToContain('4 imagens órfãs')
            ->expectsConfirmation('Apagar estas imagens? Não dá para desfazer.', 'yes')
            ->assertSuccessful();

        Storage::assertMissing(['jogos/antiga.jpg', 'jogos/mini/antiga.webp', 'jogos/galeria/velha.jpg', 'avatars/apagado.jpg']);
        Storage::assertExists(['jogos/capa.jpg', 'jogos/mini/capa.webp', 'jogos/galeria/s1.jpg', 'estudios/rare.png', 'avatars/ana.jpg']);
    }

    public function test_sem_confirmar_ou_com_listar_nao_apaga_nada(): void
    {
        $this->artisan('imagens:limpar-orfas')
            ->expectsConfirmation('Apagar estas imagens? Não dá para desfazer.', 'no')
            ->assertSuccessful();
        $this->artisan('imagens:limpar-orfas', ['--listar' => true])->assertSuccessful();

        Storage::assertExists('jogos/antiga.jpg');
    }

    public function test_sem_orfas_diz_que_esta_arrumado(): void
    {
        Storage::delete(['jogos/antiga.jpg', 'jogos/mini/antiga.webp', 'jogos/galeria/velha.jpg', 'avatars/apagado.jpg']);

        $this->artisan('imagens:limpar-orfas')->expectsOutputToContain('Não há imagens órfãs')->assertSuccessful();
    }
}
