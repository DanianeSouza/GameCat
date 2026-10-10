<?php

namespace Tests\Feature;

use App\Services\Rawg\RawgCliente;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Importação de jogos da RAWG (php artisan jogos:importar), sem internet:
 * as respostas da API são simuladas com Http::fake.
 */
class ImportarJogosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.rawg.key' => 'chave-de-teste', 'services.rawg.url' => 'https://api.rawg.test/api']);
        Storage::fake(config('filesystems.default'));

        Http::fake([
            'api.rawg.test/api/games/3498*' => Http::response([
                'description_raw' => 'Um jogo de mundo aberto.',
                'developers' => [['id' => 3524, 'name' => 'Rockstar North']],
                'publishers' => [['id' => 2155, 'name' => 'Rockstar Games']],
            ]),
            'api.rawg.test/api/games/9999*' => Http::response([
                'description_raw' => '',
                'developers' => [],
                'publishers' => [],
            ]),
            'api.rawg.test/api/games*' => Http::response([
                'next' => null,
                'results' => [
                    [
                        'id' => 3498,
                        'name' => 'Grand Theft Auto V',
                        'released' => '2013-09-17',
                        'background_image' => 'https://media.rawg.io/capa.jpg',
                        'genres' => [['slug' => 'action', 'name' => 'Action']],
                        'esrb_rating' => ['slug' => 'mature'],
                        'platforms' => [
                            ['platform' => ['id' => 4, 'name' => 'PC', 'slug' => 'pc']],
                            ['platform' => ['id' => 187, 'name' => 'PlayStation 5', 'slug' => 'playstation5']],
                            ['platform' => ['id' => 186, 'name' => 'Xbox Series S/X', 'slug' => 'xbox-series-x']],
                            ['platform' => ['id' => 16, 'name' => 'PlayStation 3', 'slug' => 'playstation3']],
                        ],
                        'stores' => [
                            ['store' => ['id' => 1, 'name' => 'Steam', 'slug' => 'steam', 'domain' => 'store.steampowered.com']],
                            ['store' => ['id' => 3, 'name' => 'PlayStation Store', 'slug' => 'playstation-store', 'domain' => 'store.playstation.com']],
                        ],
                        'short_screenshots' => [
                            ['image' => 'https://media.rawg.io/capa.jpg'],
                            ['image' => 'https://media.rawg.io/s1.jpg'],
                            ['image' => 'https://media.rawg.io/s2.jpg'],
                        ],
                    ],
                    [
                        'id' => 9999,
                        'name' => 'Jogo Sem Estúdio',
                        'released' => '2020-01-01',
                        'background_image' => null,
                        'genres' => [],
                        'esrb_rating' => null,
                        'platforms' => [['platform' => ['id' => 21, 'name' => 'Android', 'slug' => 'android']]],
                        'short_screenshots' => [],
                    ],
                    [
                        'id' => 7777,
                        'name' => 'Ainda Por Lançar',
                        'released' => null,
                    ],
                ],
            ]),
            'media.rawg.io/*' => Http::response(self::jpegMinimo()),
        ]);
    }

    /** Um JPEG verdadeiro de 2x2 píxeis (o importador recusa o que não for imagem). */
    private static function jpegMinimo(): string
    {
        $imagem = imagecreatetruecolor(2, 2);
        ob_start();
        imagejpeg($imagem);

        return ob_get_clean();
    }

    public function test_recusa_imagens_fora_da_rawg_e_ficheiros_que_nao_sao_imagens(): void
    {
        $cliente = new RawgCliente();

        $this->assertNull($cliente->descarregarImagem('http://media.rawg.io/capa.jpg'));    // sem https
        $this->assertNull($cliente->descarregarImagem('https://169.254.169.254/latest'));   // outro servidor
        $this->assertNull($cliente->descarregarImagem('https://media.rawg.io.mau.pt/x.jpg'));
        $this->assertNotNull($cliente->descarregarImagem('https://media.rawg.io/capa.jpg'));
    }

    public function test_falha_de_rede_nao_mostra_a_chave_e_limpa_as_caches(): void
    {
        Cache::put('fundo-capas', ['velha'], 600);
        Http::fake(fn () => throw new ConnectionException('cURL error 6 em https://api.rawg.test/api/games?key=chave-de-teste'));

        $this->artisan('jogos:importar')
            ->expectsOutputToContain('***')
            ->doesntExpectOutputToContain('chave-de-teste')
            ->assertFailed();

        $this->assertFalse(Cache::has('fundo-capas'));
    }

    public function test_importa_jogos_com_dados_convertidos_para_o_catalogo(): void
    {
        $this->artisan('jogos:importar', ['--por-seccao' => 3])->assertSuccessful();

        $gta = DB::table('jogos')->where('rawg_id', 3498)->first();
        $this->assertSame('Grand Theft Auto V', $gta->nome);
        $this->assertSame('Ação', $gta->genero);          // género traduzido
        $this->assertSame('18', $gta->pegi);              // ESRB Mature → PEGI 18
        $this->assertSame('Um jogo de mundo aberto.', $gta->descricao);
        Storage::assertExists($gta->capa);

        $estudio = DB::table('estudios')->where('id', $gta->estudio_id)->first();
        $this->assertSame('Rockstar North', $estudio->nome);
        $this->assertSame('Edimburgo, Reino Unido', $estudio->localizacao);

        // 2 screenshots (a 1.ª "short screenshot" é a capa e é saltada)
        $this->assertSame(2, DB::table('imagens_jogo')->where('jogo_id', $gta->id)->count());

        // Sem estúdio na RAWG → estúdio "desconhecido"; sem data → ignorado
        $this->assertDatabaseHas('estudios', ['nome' => 'Estúdio desconhecido']);
        $this->assertDatabaseMissing('jogos', ['rawg_id' => 7777]);
    }

    public function test_guarda_plataformas_editoras_e_lojas(): void
    {
        $this->artisan('jogos:importar', ['--por-seccao' => 3])->assertSuccessful();
        $gta = DB::table('jogos')->where('rawg_id', 3498)->value('id');

        $plataformas = DB::table('jogo_plataforma')->join('plataformas', 'plataformas.id', 'jogo_plataforma.plataforma_id')
            ->where('jogo_id', $gta)->pluck('plataformas.familia', 'plataformas.slug')->all();
        $this->assertEqualsCanonicalizing(['pc', 'playstation5', 'xbox-series-x', 'playstation3'], array_keys($plataformas));
        $this->assertSame('playstation', $plataformas['playstation3']); // consola antiga: família deduzida do slug

        // As plataformas base (criadas na instalação) são reaproveitadas, não duplicadas
        $this->assertSame(1, DB::table('plataformas')->where('slug', 'pc')->count());
        $this->assertSame(4, DB::table('plataformas')->where('slug', 'pc')->value('rawg_id'));

        $this->assertDatabaseHas('editoras', ['nome' => 'Rockstar Games', 'rawg_id' => 2155]);
        $this->assertSame(1, DB::table('jogo_editora')->where('jogo_id', $gta)->count());
        $this->assertSame(['playstation-store', 'steam'], DB::table('jogo_loja')->join('lojas', 'lojas.id', 'jogo_loja.loja_id')
            ->where('jogo_id', $gta)->orderBy('lojas.slug')->pluck('lojas.slug')->all());
    }

    public function test_cada_seccao_e_pedida_a_rawg_sem_repetir_jogos(): void
    {
        $this->artisan('jogos:importar', ['--por-seccao' => 3])->assertSuccessful();

        // Uma lista por família (android, ios, pc, playstation, xbox, nintendo)
        Http::assertSent(fn ($pedido) => str_contains($pedido->url(), 'parent_platforms=8'));
        Http::assertSent(fn ($pedido) => str_contains($pedido->url(), 'parent_platforms=7'));
        // A RAWG devolveu os mesmos jogos às 6 listas, mas cada um só entra uma vez
        $this->assertSame(2, DB::table('jogos')->count());
    }

    public function test_so_algumas_seccoes(): void
    {
        $this->artisan('jogos:importar', ['--por-seccao' => 3, '--seccoes' => 'android,ios'])->assertSuccessful();

        Http::assertSent(fn ($pedido) => str_contains($pedido->url(), 'parent_platforms=8'));
        Http::assertNotSent(fn ($pedido) => str_contains($pedido->url(), 'parent_platforms=2'));
    }

    public function test_seccao_desconhecida_da_erro(): void
    {
        $this->artisan('jogos:importar', ['--seccoes' => 'sega'])
            ->expectsOutputToContain('Secção desconhecida')
            ->assertFailed();
        Http::assertNothingSent();
    }

    public function test_importar_duas_vezes_nao_duplica(): void
    {
        $this->artisan('jogos:importar', ['--por-seccao' => 3])->assertSuccessful();
        $this->artisan('jogos:importar', ['--por-seccao' => 3])->assertSuccessful();

        $this->assertSame(2, DB::table('jogos')->count());
        $this->assertSame(2, DB::table('estudios')->count());
        $this->assertSame(2, DB::table('imagens_jogo')->count());
        $this->assertSame(1, DB::table('editoras')->count());
        $this->assertSame(4, DB::table('jogo_plataforma')->where('jogo_id', DB::table('jogos')->where('rawg_id', 3498)->value('id'))->count());
    }

    public function test_limpar_apaga_o_catalogo_inventado(): void
    {
        $estudioId = DB::table('estudios')->insertGetId(['nome' => 'Estúdio Inventado', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('jogos')->insert([
            'nome' => 'Jogo Inventado', 'data_lancamento' => '2020-01-01', 'estudio_id' => $estudioId,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->artisan('jogos:importar', ['--por-seccao' => 3, '--limpar' => true])
            ->expectsConfirmation('Continuar?', 'yes')
            ->assertSuccessful();

        $this->assertDatabaseMissing('jogos', ['nome' => 'Jogo Inventado']);
        $this->assertDatabaseMissing('estudios', ['nome' => 'Estúdio Inventado']);
        $this->assertDatabaseHas('jogos', ['rawg_id' => 3498]);
    }

    public function test_limpar_sem_confirmar_nao_apaga_nada(): void
    {
        DB::table('estudios')->insert(['nome' => 'Fica', 'created_at' => now(), 'updated_at' => now()]);

        $this->artisan('jogos:importar', ['--limpar' => true])
            ->expectsConfirmation('Continuar?', 'no')
            ->assertSuccessful();

        $this->assertDatabaseHas('estudios', ['nome' => 'Fica']);
        Http::assertNothingSent();
    }

    public function test_sem_chave_mostra_erro_claro(): void
    {
        config(['services.rawg.key' => null]);

        $this->artisan('jogos:importar')
            ->expectsOutputToContain('RAWG_API_KEY')
            ->assertFailed();
    }

    public function test_rodape_tem_o_link_obrigatorio_para_a_rawg(): void
    {
        $this->get(route('jogos.index'))->assertSee('https://rawg.io', false);
    }
}
