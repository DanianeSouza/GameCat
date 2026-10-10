<?php

namespace Tests\Feature;

use App\Queries\InicioQuery;
use App\Services\ManutencaoService;
use App\Services\Rawg\ImportadorRawg;
use App\Support\Premios;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Secções temáticas da página inicial e os dados da RAWG que as alimentam. */
class SeccoesInicioTest extends TestCase
{
    use RefreshDatabase;

    protected function jogo(string $nome, array $extra = [], array $tags = []): int
    {
        $estudio = DB::table('estudios')->insertGetId(['nome' => 'Estúdio ' . md5($nome), 'created_at' => now(), 'updated_at' => now()]);
        $id = DB::table('jogos')->insertGetId($extra + [
            'nome' => $nome, 'data_lancamento' => '2020-01-01', 'estudio_id' => $estudio, 'capa' => 'jogos/x.jpg',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        foreach ($tags as $tag) {
            DB::table('jogo_tag')->insert(['jogo_id' => $id, 'tag' => $tag]);
        }

        return $id;
    }

    public function test_inicio_mostra_as_seccoes_com_jogos_e_esconde_as_vazias(): void
    {
        $ano = now()->year;
        $this->jogo('Novo do Ano', ['data_lancamento' => "{$ano}-03-01", 'popularidade' => 500, 'metacritic' => 91]);
        $this->jogo('Jogo Co-op', ['popularidade' => 10], ['co-op']);
        $this->jogo('Arena Online', [], ['online-multiplayer']);
        $this->jogo('Grátis Total', ['rating_rawg' => 4.2], ['free-to-play']);
        $this->jogo('Pequenino', ['tamanho_gb' => 0.5]);
        $this->jogo('Adorado', ['rating_rawg' => 4.8, 'avaliacoes_rawg' => 900]);

        $this->get(route('home'))->assertOk()
            ->assertSeeInOrder(["Melhores de {$ano}", 'Novo do Ano', 'Jogar com amigos', 'Jogo Co-op', 'Multiplayer', 'Arena Online',
                'Melhores free to play', 'Grátis Total', 'Jogos mais leves', 'Pequenino', 'Favoritos do público', 'Adorado'])
            ->assertSee('Metacritic 91')
            ->assertSee('512 MB')
            ->assertSee('4,8 / 5')
            ->assertDontSee('Premiados e indicados') // sem jogos premiados, a secção não aparece
            ->assertSee('data-carrossel', false);
    }

    public function test_premios_conhecidos_batem_pelo_nome_e_pelo_ano(): void
    {
        $this->assertSame('Jogo do Ano · The Game Awards 2018', Premios::para('God of War', '2018-04-20'));
        $this->assertNull(Premios::para('God of War', '2005-03-22')); // o antigo, com o mesmo nome
        $this->assertSame('Indicado a Jogo do Ano · The Game Awards 2018', Premios::para("Marvel's Spider-Man", '2018-09-07'));
        $this->assertNull(Premios::para('Jogo Qualquer', '2018-01-01'));

        $id = $this->jogo('The Witcher 3: Wild Hunt', ['data_lancamento' => '2015-05-18']);
        $manual = $this->jogo('Outro', ['premios' => 'Prémio escrito pelo admin']);
        $this->assertSame(1, app(ManutencaoService::class)->marcarPremios());
        $this->assertSame('Jogo do Ano · The Game Awards 2015', DB::table('jogos')->where('id', $id)->value('premios'));
        $this->assertSame('Prémio escrito pelo admin', DB::table('jogos')->where('id', $manual)->value('premios'));

        Cache::forget(InicioQuery::CACHE);
        $this->get(route('home'))->assertSee('Premiados e indicados')->assertSee('Jogo do Ano 2015');
    }

    public function test_tamanho_lido_dos_requisitos_de_pc(): void
    {
        $this->assertSame(50.0, ImportadorRawg::tamanhoGb([['requirements' => ['minimum' => 'OS: Windows 10 Storage: 50 GB available space']]]));
        $this->assertSame(0.5, ImportadorRawg::tamanhoGb([['requirements' => ['minimum' => 'Hard Drive: 512 MB']]]));
        $this->assertNull(ImportadorRawg::tamanhoGb([['requirements' => []]]));
    }

    public function test_so_guarda_as_etiquetas_uteis(): void
    {
        $id = $this->jogo('Etiquetas');
        app(ImportadorRawg::class)->guardarTags($id, [['slug' => 'co-op'], ['slug' => 'atmospheric'], ['slug' => 'free-to-play']]);

        $this->assertEqualsCanonicalizing(['co-op', 'free-to-play'], DB::table('jogo_tag')->where('jogo_id', $id)->pluck('tag')->all());
    }

    public function test_seccoes_funcionam_com_cache_em_ficheiro(): void
    {
        // A cache em ficheiro/base de dados não recria objetos: tem de guardar só arrays
        config(['cache.default' => 'file']);
        Cache::forget(InicioQuery::CACHE);
        $this->jogo('Pequenino', ['tamanho_gb' => 2]);

        app(InicioQuery::class)->seccoes();
        $seccoes = app(InicioQuery::class)->seccoes(); // segunda vez: vem da cache
        $this->assertSame('Pequenino', $seccoes[0]['jogos']->first()->nome);
        $this->get(route('home'))->assertOk()->assertSee('Pequenino');
        Cache::forget(InicioQuery::CACHE);
    }

    public function test_botao_da_montra_explica_o_que_faz(): void
    {
        $this->jogo('Com Capa');
        $this->get(route('home'))->assertSee('Parar a troca automática dos destaques')->assertSee('data-montra-rotulo', false);
    }
}
