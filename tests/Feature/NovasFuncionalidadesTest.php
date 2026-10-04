<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Imagens;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Pesquisa rápida (Ctrl+K), estatísticas, jogos semelhantes, vista em
 * grelha do catálogo e cor de destaque das capas.
 */
class NovasFuncionalidadesTest extends TestCase
{
    use RefreshDatabase;

    protected function criarEstudio(string $nome = 'Rare'): int
    {
        return DB::table('estudios')->insertGetId(['nome' => $nome, 'created_at' => now(), 'updated_at' => now()]);
    }

    protected function criarJogo(string $nome, int $estudioId, array $extra = []): int
    {
        return DB::table('jogos')->insertGetId(array_merge([
            'nome' => $nome, 'data_lancamento' => '2020-05-01', 'estudio_id' => $estudioId,
            'created_at' => now(), 'updated_at' => now(),
        ], $extra));
    }

    /** Guarda no disco falso uma imagem JPEG de uma só cor. */
    protected function imagemJpeg(string $caminho, int $largura, int $altura, array $rgb): void
    {
        $imagem = imagecreatetruecolor($largura, $altura);
        imagefill($imagem, 0, 0, imagecolorallocate($imagem, ...$rgb));
        // Ruído para o JPEG não ficar artificialmente pequeno
        for ($i = 0; $i < 4000; $i++) {
            imagesetpixel($imagem, random_int(0, $largura - 1), random_int(0, $altura - 1), imagecolorallocate($imagem, random_int(0, 255), random_int(0, 255), random_int(0, 255)));
        }
        ob_start();
        imagejpeg($imagem, null, 100);
        Storage::put($caminho, ob_get_clean());
        imagedestroy($imagem);
    }

    // ---------- Pesquisa rápida ----------

    public function test_pesquisa_rapida_mostra_primeiro_os_que_comecam_pelo_texto(): void
    {
        $rare = $this->criarEstudio('Rare');
        $this->criarJogo('Shadow of Halo', $rare);
        $this->criarJogo('Halo Infinite', $rare);

        $resposta = $this->getJson(route('pesquisa.rapida', ['q' => 'halo']))->assertOk();

        $this->assertSame(['Halo Infinite', 'Shadow of Halo'], array_column($resposta->json('jogos'), 'nome'));
        $this->assertSame(route('jogos.show', DB::table('jogos')->where('nome', 'Halo Infinite')->value('id')), $resposta->json('jogos.0.url'));
        $this->assertFalse($resposta->json('sugestoes'));
    }

    public function test_pesquisa_rapida_tambem_encontra_estudios(): void
    {
        $this->criarEstudio('Playground Games');

        $this->getJson(route('pesquisa.rapida', ['q' => 'playground']))
            ->assertOk()
            ->assertJsonPath('estudios.0.nome', 'Playground Games')
            ->assertJsonPath('estudios.0.detalhe', '0 jogos');
    }

    public function test_pesquisa_rapida_sem_texto_devolve_sugestoes(): void
    {
        $this->criarJogo('Forza Horizon 5', $this->criarEstudio(), ['capa' => 'jogos/forza.jpg']);

        $this->getJson(route('pesquisa.rapida'))
            ->assertOk()
            ->assertJsonPath('sugestoes', true)
            ->assertJsonPath('jogos.0.nome', 'Forza Horizon 5');
    }

    public function test_pesquisa_rapida_trata_percentagem_como_texto(): void
    {
        $this->criarJogo('Forza Horizon 5', $this->criarEstudio());

        $this->getJson(route('pesquisa.rapida', ['q' => '%%']))->assertOk()->assertJsonCount(0, 'jogos');
    }

    public function test_pesquisa_rapida_rejeita_texto_demasiado_longo(): void
    {
        $this->getJson(route('pesquisa.rapida', ['q' => str_repeat('a', 101)]))->assertStatus(422);
    }

    public function test_layout_tem_a_caixa_de_pesquisa(): void
    {
        $this->get(route('home'))->assertSee('id="pesquisa-rapida"', false)->assertSee('data-pesquisa-abrir', false);
    }

    // ---------- Estatísticas ----------

    public function test_estatisticas_mostram_os_numeros_do_catalogo(): void
    {
        $rare = $this->criarEstudio('Rare');
        $this->criarJogo('Sea of Thieves', $rare, ['genero' => 'Aventura', 'pegi' => '12', 'data_lancamento' => '2018-03-20']);
        $this->criarJogo('Banjo-Kazooie', $rare, ['genero' => 'Plataformas', 'data_lancamento' => '1998-06-29']);

        $this->actingAs(\App\Models\User::factory()->create())->get(route('estatisticas'))
            ->assertOk()
            ->assertViewHas('totalJogos', 2)
            ->assertViewHas('porAno', fn ($anos) => $anos->count() === 21 && $anos->sum('total') === 2) // 1998 a 2018, sem buracos
            ->assertViewHas('porPegi', fn ($pegi) => $pegi->pluck('rotulo')->all() === ['PEGI 12', 'Sem PEGI'])
            ->assertSee('Aventura')
            ->assertSee('Rare');
    }

    public function test_estatisticas_sem_jogos_mostram_estado_vazio(): void
    {
        $this->actingAs(\App\Models\User::factory()->create())->get(route('estatisticas'))->assertOk()->assertSee('Ainda não há jogos no catálogo');
    }

    public function test_estatisticas_so_para_quem_tem_sessao(): void
    {
        $this->get(route('estatisticas'))->assertRedirect(route('login'));
    }

    // ---------- Jogos semelhantes ----------

    public function test_ficha_mostra_semelhantes_do_mesmo_estudio_primeiro_e_sem_o_proprio(): void
    {
        $rare = $this->criarEstudio('Rare');
        $outro = $this->criarEstudio('Outro');
        $jogo = $this->criarJogo('Sea of Thieves', $rare, ['genero' => 'Aventura']);
        $this->criarJogo('Aventura Alheia', $outro, ['genero' => 'Aventura']);
        $this->criarJogo('Banjo', $rare, ['genero' => 'Plataformas']);
        $this->criarJogo('Corrida Qualquer', $outro, ['genero' => 'Corrida']);

        $this->get(route('jogos.show', $jogo))
            ->assertOk()
            ->assertViewHas('semelhantes', fn ($lista) => $lista->pluck('nome')->all() === ['Banjo', 'Aventura Alheia'])
            ->assertSee('Também podes gostar');
    }

    // ---------- Vistas e ordenação do catálogo ----------

    public function test_catalogo_so_tem_a_vista_de_capas(): void
    {
        $this->criarJogo('Halo Infinite', $this->criarEstudio());

        $this->get(route('jogos.index', ['vista' => 'tabela']))
            ->assertOk()
            ->assertSee('Halo Infinite')
            ->assertDontSee('data-table', false)
            ->assertDontSee('Tabela');
    }

    public function test_ordenar_por_data_e_por_avaliacao(): void
    {
        $estudio = $this->criarEstudio();
        $antigo = DB::table('jogos')->insertGetId(['nome' => 'A Antigo', 'data_lancamento' => '2001-01-01', 'estudio_id' => $estudio, 'created_at' => now(), 'updated_at' => now()]);
        $novo = DB::table('jogos')->insertGetId(['nome' => 'B Novo', 'data_lancamento' => '2024-01-01', 'estudio_id' => $estudio, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('jogos')->insert(['nome' => 'C Sem Reviews', 'data_lancamento' => '2010-01-01', 'estudio_id' => $estudio, 'created_at' => now(), 'updated_at' => now()]);
        foreach ([[$antigo, 5], [$novo, 2]] as [$jogo, $nota]) {
            DB::table('reviews')->insert(['jogo_id' => $jogo, 'user_id' => \App\Models\User::factory()->create()->id, 'rating' => $nota, 'created_at' => now(), 'updated_at' => now()]);
        }

        $nomes = fn ($ordem) => $this->get(route('jogos.index', ['ordem' => $ordem]))->viewData('jogos')->pluck('nome')->all();

        $this->assertSame(['B Novo', 'C Sem Reviews', 'A Antigo'], $nomes('recentes'));
        $this->assertSame(['A Antigo', 'B Novo', 'C Sem Reviews'], $nomes('avaliacao')); // sem reviews no fim
        $this->assertSame(['A Antigo', 'B Novo', 'C Sem Reviews'], $nomes('qualquer-coisa')); // desconhecida → nome
    }

    // ---------- Cor de destaque e otimização ----------

    public function test_cor_dominante_segue_a_cor_da_capa(): void
    {
        Storage::fake(config('filesystems.default'));
        $this->imagemJpeg('jogos/vermelha.jpg', 64, 36, [200, 20, 20]);

        $cor = Imagens::corDominante('jogos/vermelha.jpg');

        $this->assertMatchesRegularExpression('/^#[0-9a-f]{6}$/', $cor);
        [$r, $g, $b] = sscanf($cor, '#%02x%02x%02x');
        $this->assertGreaterThan($g, $r);
        $this->assertGreaterThan($b, $r);
    }

    public function test_comando_jogos_cores_preenche_os_que_faltam(): void
    {
        Storage::fake(config('filesystems.default'));
        $this->imagemJpeg('jogos/azul.jpg', 64, 36, [20, 40, 220]);
        $jogo = $this->criarJogo('Halo', $this->criarEstudio(), ['capa' => 'jogos/azul.jpg']);

        $this->artisan('jogos:cores')->assertSuccessful();

        $this->assertNotNull(DB::table('jogos')->where('id', $jogo)->value('cor'));
    }

    public function test_otimizar_reduz_imagens_grandes_e_nao_recomprime(): void
    {
        Storage::fake(config('filesystems.default'));
        $this->imagemJpeg('jogos/grande.jpg', 2400, 1350, [30, 120, 60]);
        $antes = Storage::size('jogos/grande.jpg');

        $this->assertTrue(Imagens::otimizar('jogos/grande.jpg'));
        $this->assertLessThan($antes, Storage::size('jogos/grande.jpg'));
        $this->assertSame(Imagens::LARGURA_MAXIMA, getimagesizefromstring(Storage::get('jogos/grande.jpg'))[0]);

        // Segunda vez: já está otimizada, fica igual
        $this->assertFalse(Imagens::otimizar('jogos/grande.jpg'));
    }

    public function test_miniatura_webp_e_criada_e_usada_nos_cartoes(): void
    {
        Storage::fake(config('filesystems.default'));
        $this->imagemJpeg('jogos/grande.jpg', 1600, 900, [30, 120, 60]);

        $this->assertSame('jogos/mini/grande.webp', Imagens::criarMiniatura('jogos/grande.jpg'));
        Storage::assertExists('jogos/mini/grande.webp');
        $this->assertSame(Imagens::LARGURA_MINIATURA, getimagesizefromstring(Storage::get('jogos/mini/grande.webp'))[0]);
        $this->assertLessThan(Storage::size('jogos/grande.jpg'), Storage::size('jogos/mini/grande.webp'));

        // O cartão usa a miniatura; sem miniatura, usa o original
        $this->assertStringEndsWith('storage/jogos/mini/grande.webp', Imagens::urlMiniatura('jogos/grande.jpg'));
        $this->assertStringEndsWith('storage/jogos/outra.jpg', Imagens::urlMiniatura('jogos/outra.jpg'));
    }

    public function test_apagar_jogo_apaga_tambem_a_miniatura(): void
    {
        Storage::fake(config('filesystems.default'));
        $this->imagemJpeg('jogos/capa.jpg', 900, 500, [200, 20, 20]);
        Imagens::criarMiniatura('jogos/capa.jpg');
        $jogo = $this->criarJogo('Halo', $this->criarEstudio(), ['capa' => 'jogos/capa.jpg']);

        $this->actingAs(User::factory()->create(['user_type' => User::USER_ADMIN]))->delete(route('jogos.destroy', $jogo));

        Storage::assertMissing('jogos/capa.jpg');
        Storage::assertMissing('jogos/mini/capa.webp');
    }

    public function test_editar_jogo_com_capa_nova_calcula_a_cor(): void
    {
        Storage::fake(config('filesystems.default'));
        $estudio = $this->criarEstudio();
        $jogo = $this->criarJogo('Halo', $estudio);
        $caminho = tempnam(sys_get_temp_dir(), 'capa');
        $imagem = imagecreatetruecolor(32, 18);
        imagefill($imagem, 0, 0, imagecolorallocate($imagem, 20, 200, 40));
        imagejpeg($imagem, $caminho);

        $this->actingAs(User::factory()->create(['user_type' => User::USER_ADMIN]))
            ->put(route('jogos.update', $jogo), [
                'nome' => 'Halo', 'data_lancamento' => '2020-05-01', 'estudio_id' => $estudio,
                'capa' => new \Illuminate\Http\UploadedFile($caminho, 'capa.jpg', 'image/jpeg', null, true),
            ]);

        $this->assertNotNull(DB::table('jogos')->where('id', $jogo)->value('cor'));
    }
}
