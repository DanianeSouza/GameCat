<?php

namespace Tests\Feature;

use App\Models\User;
use App\Queries\VerificacaoCatalogoQuery;
use App\Services\Rawg\ImportadorRawg;
use App\Services\Rawg\ReparadorCatalogo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Arrumação do catálogo (php artisan catalogo:reparar), sem internet.
 * Os problemas vêm de casos reais: jogos do catálogo antigo repetidos ao
 * lado dos da RAWG, plataformas erradas e jogos atribuídos ao estúdio que
 * só fez o porte (a RAWG lista os developers por ordem alfabética).
 */
class RepararCatalogoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.rawg.key' => 'chave-de-teste', 'services.rawg.url' => 'https://api.rawg.test/api']);
        Storage::fake(config('filesystems.default'));

        Http::fake([
            // Batman: a RAWG põe a Feral (porte para Mac) antes da Rocksteady
            'api.rawg.test/api/games/13537/screenshots*' => Http::response(['results' => [
                ['image' => 'https://media.rawg.io/capa.jpg'], ['image' => 'https://media.rawg.io/s1.jpg'],
            ]]),
            'api.rawg.test/api/games/13537*' => Http::response([
                'background_image' => 'https://media.rawg.io/batman.jpg',
                'developers' => [['id' => 1, 'name' => 'Feral Interactive'], ['id' => 2, 'name' => 'Rocksteady Studios']],
                'publishers' => [['id' => 10, 'name' => 'Warner Bros. Interactive']],
                'platforms' => [
                    ['platform' => ['id' => 4, 'name' => 'PC', 'slug' => 'pc']],
                    ['platform' => ['id' => 16, 'name' => 'PlayStation 3', 'slug' => 'playstation3']],
                ],
            ]),
            'api.rawg.test/api/games/22509*' => Http::response([
                'developers' => [['id' => 3, 'name' => 'Mojang']],
                'publishers' => [],
                'platforms' => [['platform' => ['id' => 4, 'name' => 'PC', 'slug' => 'pc']]],
            ]),
            // Pesquisa por nome (jogos sem rawg_id)
            'api.rawg.test/api/games?*search=Minecraft*' => Http::response(['results' => [
                ['id' => 22509, 'name' => 'Minecraft'], ['id' => 5, 'name' => 'Minecraft Dungeons'],
            ]]),
            'api.rawg.test/api/games?*' => Http::response(['results' => []]),
            'media.rawg.io/*' => Http::response(self::jpeg()),
        ]);
    }

    private static function jpeg(): string
    {
        $imagem = imagecreatetruecolor(2, 2);
        ob_start();
        imagejpeg($imagem);

        return ob_get_clean();
    }

    private function estudio(string $nome, ?int $rawgId = null): int
    {
        return DB::table('estudios')->insertGetId(['nome' => $nome, 'rawg_id' => $rawgId, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function jogo(string $nome, int $estudioId, ?int $rawgId = null, array $plataformas = []): int
    {
        $id = DB::table('jogos')->insertGetId([
            'nome' => $nome, 'estudio_id' => $estudioId, 'rawg_id' => $rawgId, 'data_lancamento' => '2011-10-18',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        foreach ($plataformas as $slug) {
            DB::table('jogo_plataforma')->insert(['jogo_id' => $id, 'plataforma_id' => DB::table('plataformas')->where('slug', $slug)->value('id')]);
        }

        return $id;
    }

    public function test_estudio_principal_salta_os_estudios_de_portes(): void
    {
        $this->assertSame('Rocksteady Studios', ImportadorRawg::escolherDeveloper([
            ['name' => 'Feral Interactive'], ['name' => 'Rocksteady Studios'],
        ])['name']);
        $this->assertSame('Aspyr', ImportadorRawg::escolherDeveloper([['name' => 'Aspyr']])['name']); // só há esse
        $this->assertNull(ImportadorRawg::escolherDeveloper([]));
    }

    public function test_nomes_comparam_sem_simbolos_nem_maiusculas(): void
    {
        $this->assertSame(ReparadorCatalogo::normalizar('The Witcher® 3: Wild Hunt'), ReparadorCatalogo::normalizar('the witcher 3 wild hunt'));
        $this->assertNotSame(ReparadorCatalogo::normalizar('Minecraft'), ReparadorCatalogo::normalizar('Minecraft Dungeons'));
    }

    public function test_sem_aplicar_so_mostra_o_relatorio(): void
    {
        $antigo = $this->jogo('Batman: Arkham City', $this->estudio('Estúdio antigo'), null, ['xbox-one']);
        $this->jogo('Batman: Arkham City', $this->estudio('Rocksteady Studios', 2), 13537);

        $this->artisan('catalogo:reparar')
            ->expectsOutputToContain('Jogos repetidos juntados ao da RAWG: 1')
            ->expectsOutputToContain('Nada foi alterado')
            ->assertSuccessful();
        $this->assertDatabaseHas('jogos', ['id' => $antigo]);
    }

    public function test_sem_aplicar_mostra_as_diferencas_para_a_rawg_sem_mudar_nada(): void
    {
        $feral = $this->estudio('Feral Interactive', 1);
        $jogo = $this->jogo('Batman: Arkham City', $feral, 13537, ['xbox-one']);

        $this->artisan('catalogo:reparar')
            ->expectsOutputToContain('Jogos diferentes da RAWG (a corrigir): 1')
            ->expectsOutputToContain('Feral Interactive → Rocksteady Studios')
            ->assertSuccessful();

        // Tudo como estava: estúdio, plataformas e nenhum estúdio novo
        $this->assertSame($feral, (int) DB::table('jogos')->where('id', $jogo)->value('estudio_id'));
        $this->assertSame(['xbox-one'], DB::table('jogo_plataforma')->join('plataformas', 'plataformas.id', 'plataforma_id')->where('jogo_id', $jogo)->pluck('slug')->all());
        $this->assertDatabaseMissing('estudios', ['nome' => 'Rocksteady Studios']);
    }

    public function test_junta_o_jogo_antigo_ao_da_rawg_e_corrige_estudio_e_plataformas(): void
    {
        $feral = $this->estudio('Feral Interactive', 1);
        $antigoEstudio = $this->estudio('Estúdio antigo');
        $antigo = $this->jogo('Batman: Arkham City', $antigoEstudio, null, ['xbox-one']);
        $novo = $this->jogo('Batman - Arkham City', $feral, 13537, ['xbox-one']);

        $pessoa = User::factory()->create();
        DB::table('reviews')->insert(['user_id' => $pessoa->id, 'jogo_id' => $antigo, 'rating' => 5, 'comentario' => 'Grande jogo', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('favoritos')->insert(['user_id' => $pessoa->id, 'jogo_id' => $antigo, 'created_at' => now(), 'updated_at' => now()]);

        $this->artisan('catalogo:reparar', ['--aplicar' => true])->expectsConfirmation(
            'Vai alterar o catálogo (os jogos repetidos são apagados depois de passar as reviews e favoritos). Continuar?', 'yes'
        )->assertSuccessful();

        // O antigo saiu; a review e o favorito passaram para o da RAWG
        $this->assertDatabaseMissing('jogos', ['id' => $antigo]);
        $this->assertDatabaseHas('reviews', ['jogo_id' => $novo, 'comentario' => 'Grande jogo']);
        $this->assertDatabaseHas('favoritos', ['jogo_id' => $novo, 'user_id' => $pessoa->id]);

        // Estúdio certo (não o do porte) e plataformas da ficha da RAWG
        $jogo = DB::table('jogos')->find($novo);
        $this->assertSame('Rocksteady Studios', DB::table('estudios')->where('id', $jogo->estudio_id)->value('nome'));
        $this->assertEqualsCanonicalizing(['pc', 'playstation3'],
            DB::table('jogo_plataforma')->join('plataformas', 'plataformas.id', 'plataforma_id')->where('jogo_id', $novo)->pluck('slug')->all());
        $this->assertDatabaseHas('jogo_editora', ['jogo_id' => $novo]);

        // Os estúdios que ficaram vazios por causa disto saíram
        $this->assertDatabaseMissing('estudios', ['id' => $antigoEstudio]);
        $this->assertDatabaseMissing('estudios', ['id' => $feral]);
        $this->assertDatabaseHas('registos_auditoria', ['acao' => 'catalogo.reparado']);
    }

    public function test_jogo_sem_rawg_e_procurado_pelo_nome_exato(): void
    {
        $mojang = $this->estudio('Mojang');
        $minecraft = $this->jogo('Minecraft', $mojang, null, ['xbox-one']);
        $inventado = $this->jogo('Jogo Que Não Existe', $mojang);

        $this->artisan('catalogo:reparar', ['--aplicar' => true])->expectsConfirmation(
            'Vai alterar o catálogo (os jogos repetidos são apagados depois de passar as reviews e favoritos). Continuar?', 'yes'
        )->expectsOutputToContain('Sem correspondência na RAWG (ficam como estão): 1')->assertSuccessful();

        $this->assertSame(22509, (int) DB::table('jogos')->where('id', $minecraft)->value('rawg_id')); // não é o "Dungeons"
        $this->assertSame(['pc'], DB::table('jogo_plataforma')->join('plataformas', 'plataformas.id', 'plataforma_id')->where('jogo_id', $minecraft)->pluck('slug')->all());
        $this->assertDatabaseHas('jogos', ['id' => $inventado, 'rawg_id' => null]);
        // O estúdio criado à mão com o mesmo nome ficou com o rawg_id (não se criou outro "Mojang")
        $this->assertSame(1, DB::table('estudios')->where('nome', 'Mojang')->count());
    }

    public function test_estudios_com_o_mesmo_nome_sao_juntados(): void
    {
        $daRawg = $this->estudio('Rare', 99);
        $repetido = $this->estudio('RARE');
        $jogo = $this->jogo('Jogo do repetido', $repetido);

        app(ReparadorCatalogo::class)->reparar(aplicar: true, procurarNaRawg: false);

        $this->assertDatabaseMissing('estudios', ['id' => $repetido]);
        $this->assertSame($daRawg, (int) DB::table('jogos')->where('id', $jogo)->value('estudio_id'));
    }

    public function test_com_imagens_troca_capa_e_galeria_pelas_da_rawg(): void
    {
        $jogo = $this->jogo('Batman: Arkham City', $this->estudio('Rocksteady Studios', 2), 13537);
        DB::table('imagens_jogo')->insert(['jogo_id' => $jogo, 'caminho' => 'jogos/galeria/errada.jpg', 'created_at' => now(), 'updated_at' => now()]);

        app(ReparadorCatalogo::class)->reparar(aplicar: true, procurarNaRawg: false, imagens: true);

        $this->assertNotNull(DB::table('jogos')->where('id', $jogo)->value('capa'));
        $this->assertDatabaseMissing('imagens_jogo', ['caminho' => 'jogos/galeria/errada.jpg']);
        $this->assertSame(1, DB::table('imagens_jogo')->where('jogo_id', $jogo)->count()); // a 1.ª screenshot é a capa
    }

    public function test_importacao_nova_usa_o_estudio_principal(): void
    {
        // A ficha (games/13537, no setUp) diz PC e PS3; a lista diz Xbox One
        app(ImportadorRawg::class)->importar([[
            'id' => 13537, 'name' => 'Batman: Arkham City', 'released' => '2011-10-18',
            'platforms' => [['platform' => ['id' => 1, 'name' => 'Xbox One', 'slug' => 'xbox-one']]],
        ]]);

        $jogo = DB::table('jogos')->where('rawg_id', 13537)->first();
        $this->assertSame('Rocksteady Studios', DB::table('estudios')->where('id', $jogo->estudio_id)->value('nome'));
        // Plataformas da ficha completa, não as da lista
        $this->assertEqualsCanonicalizing(['pc', 'playstation3'], DB::table('jogo_plataforma')->join('plataformas', 'plataformas.id', 'plataforma_id')->where('jogo_id', $jogo->id)->pluck('slug')->all());
    }

    // ---------- catalogo:verificar ----------

    public function test_verificar_encontra_imagens_repetidas_estudios_de_portes_e_repetidos(): void
    {
        Storage::put('jogos/a.jpg', 'mesma imagem');
        Storage::put('jogos/b.jpg', 'mesma imagem');
        $feral = $this->estudio('Feral Interactive');
        $outro = $this->estudio('Rare');
        $a = $this->jogo('Jogo A', $feral, 1, ['pc']);
        $b = $this->jogo('Jogo B', $outro, 2, ['pc']);
        DB::table('jogos')->where('id', $a)->update(['capa' => 'jogos/a.jpg']);
        DB::table('imagens_jogo')->insert(['jogo_id' => $b, 'caminho' => 'jogos/b.jpg', 'created_at' => now(), 'updated_at' => now()]);
        $this->jogo('Jogo B', $outro);
        DB::table('imagens_jogo')->insert(['jogo_id' => $a, 'caminho' => 'jogos/sumiu.jpg', 'created_at' => now(), 'updated_at' => now()]);

        $problemas = app(VerificacaoCatalogoQuery::class)->problemas();

        $this->assertSame(['Jogo A, Jogo B'], $problemas['imagens_repetidas']);
        $this->assertCount(1, $problemas['estudio_de_portes']);
        $this->assertCount(1, $problemas['nomes_repetidos']);
        $this->assertCount(1, $problemas['sem_plataformas']);
        $this->assertCount(1, $problemas['sem_rawg']);
        $this->assertSame(['Jogo A: jogos/sumiu.jpg'], $problemas['ficheiros_em_falta']);

        $this->artisan('catalogo:verificar')
            ->expectsOutputToContain('A mesma imagem em jogos diferentes: 1')
            ->assertSuccessful();
    }
}
