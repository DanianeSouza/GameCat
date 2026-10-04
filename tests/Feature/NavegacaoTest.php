<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * As três formas de navegação (config/interface.php) e as listas contínuas
 * ("Mostrar mais" em vez das páginas 1 2 3...).
 */
class NavegacaoTest extends TestCase
{
    use RefreshDatabase;

    private function criarJogos(int $quantos): void
    {
        $estudio = DB::table('estudios')->insertGetId(['nome' => 'Estúdio', 'created_at' => now(), 'updated_at' => now()]);
        foreach (range(1, $quantos) as $i) {
            DB::table('jogos')->insert([
                'nome' => sprintf('Jogo %03d', $i), 'estudio_id' => $estudio, 'genero' => 'RPG', 'pegi' => 12,
                'data_lancamento' => '2020-01-01', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function test_por_omissao_usa_a_barra_lateral(): void
    {
        $this->get(route('jogos.index'))
            ->assertOk()
            ->assertSee('data-navegacao="lateral"', false)
            ->assertSee('id="menu-mobile"', false)
            ->assertDontSee('id="gaveta"', false);
    }

    public function test_a_variante_gaveta_tem_cabecalho_pilula_e_gaveta(): void
    {
        $this->get(route('jogos.index', ['navegacao' => 'gaveta']))
            ->assertOk()
            ->assertSee('data-navegacao="gaveta"', false)
            ->assertSee('data-cabecalho', false)
            ->assertSee('data-pilula', false)
            ->assertSee('<dialog id="gaveta"', false)
            ->assertSee('aria-label="Principal"', false)
            ->assertSee('data-gaveta-fixar', false)
            ->assertDontSee('id="menu-mobile"', false);

        // A escolha fica na sessão para as páginas seguintes
        $this->get(route('estudios.index'))->assertSee('data-navegacao="gaveta"', false);
    }

    public function test_a_variante_rail_tem_a_barra_de_icones(): void
    {
        $this->get(route('jogos.index', ['navegacao' => 'rail']))
            ->assertOk()
            ->assertSee('class="rail"', false)
            ->assertSee('<dialog id="gaveta"', false)
            ->assertDontSee('data-gaveta-fixar', false)
            ->assertDontSee('aria-label="Principal"', false);
    }

    public function test_valor_invalido_e_ignorado_e_a_configuracao_manda(): void
    {
        config(['interface.navegacao' => 'rail']);
        $this->get(route('jogos.index', ['navegacao' => '<script>']))
            ->assertOk()
            ->assertSee('data-navegacao="rail"', false);
    }

    public function test_gaveta_mostra_as_pesquisas_recentes_de_quem_tem_sessao(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('jogos.index', ['search' => 'zelda', 'navegacao' => 'gaveta']))->assertOk();

        $this->actingAs($user)->get(route('estudios.index'))
            ->assertSee('Pesquisas recentes')
            ->assertSee(route('jogos.index', ['search' => 'zelda']), false)
            // Nos estúdios, a pesquisa da gaveta procura estúdios
            ->assertSee('action="' . route('estudios.index') . '"', false);
    }

    public function test_menu_da_administracao_aparece_na_barra_de_icones(): void
    {
        $admin = User::factory()->create(['user_type' => User::USER_ADMIN]);
        $this->actingAs($admin)->get(route('dashboard', ['navegacao' => 'rail']))
            ->assertOk()
            ->assertSee(route('admin.auditoria.index'), false)
            ->assertSee('rail__item--admin', false);
    }

    public function test_catalogo_e_uma_lista_continua(): void
    {
        $this->criarJogos(30);

        $this->get(route('jogos.index'))
            ->assertOk()
            ->assertSee('data-lista-continua="jogos"', false)
            ->assertSee('data-lista-continua-mais', false)
            ->assertSee('Mostrar mais 6')
            ->assertSee('data-total="30"', false)
            ->assertSee('Jogo 024')
            ->assertDontSee('Jogo 025');

        // A página seguinte (o que o "Mostrar mais" vai buscar) tem o resto e já não tem botão
        $this->get(route('jogos.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('Jogo 025')
            ->assertSee('Chegaste ao fim da lista.')
            ->assertDontSee('data-lista-continua-mais', false);
    }

    public function test_listas_de_estudios_editoras_e_plataformas_tambem_sao_continuas(): void
    {
        $this->get(route('estudios.index'))->assertOk();
        foreach (['resources/views/estudios/index.blade.php', 'resources/views/editoras/index.blade.php', 'resources/views/editoras/show.blade.php', 'resources/views/plataformas/show.blade.php', 'resources/views/jogos/all.blade.php'] as $vista) {
            $codigo = file_get_contents(base_path($vista));
            $this->assertStringContainsString("links('pagination::continuo')", $codigo, $vista);
            $this->assertStringContainsString('data-lista-continua=', $codigo, $vista);
        }
    }

    public function test_ficha_fica_nos_vistos_recentemente(): void
    {
        $this->criarJogos(1);
        $id = DB::table('jogos')->value('id');

        $this->get(route('jogos.show', $id))
            ->assertOk()
            ->assertSee('data-visto=', false)
            ->assertSee('&quot;url&quot;:&quot;\/jogos\/' . $id . '\/detalhes&quot;', false);
    }
}
