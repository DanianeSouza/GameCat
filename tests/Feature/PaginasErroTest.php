<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Páginas de erro (resources/views/errors) e garantia de que nenhuma rota
 * rebenta com erro 500 quando recebe IDs que não existem.
 *
 * Os testes correm com APP_DEBUG=false, como no site publicado: é nesse
 * modo que o Laravel usa as páginas personalizadas em vez do ecrã técnico.
 */
class PaginasErroTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.debug' => false]);

        // Rotas só para os testes, que provocam cada tipo de erro
        Route::middleware('web')->group(function () {
            Route::get('/_teste/erro/{codigo}', fn (int $codigo) => abort($codigo));
            Route::get('/_teste/excecao', fn () => throw new \RuntimeException('SEGREDO-INTERNO /var/www/.env'));
        });
    }

    // ---------- Cada código mostra a página certa ----------

    public function test_cada_erro_mostra_a_sua_pagina_em_portugues(): void
    {
        $esperado = [
            401 => 'Precisas de entrar',
            403 => 'Acesso negado',
            404 => 'Página não encontrada',
            419 => 'A sessão expirou',
            429 => 'Demasiados pedidos',
            500 => 'Algo correu mal',
            503 => 'Em manutenção',
            405 => 'Pedido inválido',       // 4xx genérico
            502 => 'Serviço indisponível',  // 5xx genérico
        ];

        foreach ($esperado as $codigo => $titulo) {
            $this->get("/_teste/erro/{$codigo}")
                ->assertStatus($codigo)
                ->assertSee($titulo)
                ->assertSee("Erro {$codigo}");
        }
    }

    public function test_erro_500_nao_mostra_detalhes_tecnicos(): void
    {
        $this->get('/_teste/excecao')
            ->assertStatus(500)
            ->assertSee('Algo correu mal')
            ->assertDontSee('SEGREDO-INTERNO')
            ->assertDontSee('RuntimeException');
    }

    public function test_jogo_e_estudio_inexistentes_mostram_pagina_404(): void
    {
        $this->get(route('jogos.show', 99999))->assertNotFound()->assertSee('Página não encontrada');
        $this->get(route('jogos.porEstudio', 99999))->assertNotFound()->assertSee('Página não encontrada');
    }

    public function test_utilizador_normal_na_area_de_admin_ve_acesso_negado(): void
    {
        $this->actingAs(User::factory()->create(['user_type' => User::USER_NORMAL]))
            ->get(route('admin.users.index'))
            ->assertForbidden()
            ->assertSee('Acesso negado');
    }

    public function test_botao_voltar_nunca_aponta_para_outro_site(): void
    {
        $this->withHeader('referer', 'https://site-malicioso.example/')
            ->get('/_teste/erro/403')
            ->assertDontSee('site-malicioso.example');
    }

    public function test_pagina_de_erro_funciona_mesmo_com_a_base_de_dados_em_baixo(): void
    {
        // Simula a base de dados indisponível: a página 500 não pode
        // depender dela (por isso não usa o layout do dashboard)
        Route::middleware('web')->get('/_teste/sem-bd', function () {
            // A partir daqui, qualquer consulta falha como se a BD estivesse
            // em baixo (incluindo as que a página de erro tentasse fazer)
            DB::beforeExecuting(fn () => throw new \RuntimeException('BD em baixo'));

            return DB::table('users')->count();
        });

        $this->get('/_teste/sem-bd')->assertStatus(500)->assertSee('Algo correu mal');
    }

    public function test_api_responde_erros_em_json(): void
    {
        // Sem token: 401 em JSON (e não a página HTML de erro)
        $this->get('/api/me')->assertUnauthorized()->assertJsonStructure(['message']);

        $token = User::factory()->create()->createToken('teste')->plainTextToken;

        $this->withToken($token)->get('/api/jogos/99999')
            ->assertNotFound()
            ->assertJson(['message' => 'Jogo não encontrado.']);
    }

    // ---------- Problemas encontrados ao varrer as rotas ----------

    public function test_logout_da_api_com_sessao_do_browser_nao_da_500(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson('/api/logout')
            ->assertOk();
    }

    public function test_passkeys_funcionam_com_o_modelo_user(): void
    {
        // Antes, o modelo User não implementava o contrato PasskeyUser e
        // registar uma passkey dava erro 500
        $this->actingAs(User::factory()->create())
            ->withSession(['auth.password_confirmed_at' => time()])
            ->getJson(route('passkey.registration-options'))
            ->assertOk();
    }

    public function test_nenhuma_rota_da_erro_500_com_ids_inexistentes(): void
    {
        $falhas = [];
        $perfis = [
            'visitante' => null,
            'normal' => User::USER_NORMAL,
            'moderador' => User::USER_MODERATOR,
            'admin' => User::USER_ADMIN,
        ];

        foreach ($perfis as $nome => $papel) {
            foreach (Route::getRoutes() as $rota) {
                $uri = $rota->uri();

                // Ignora as rotas deste teste e o login Google (vai à internet)
                if (str_starts_with($uri, '_') || str_contains($uri, 'google')) {
                    continue;
                }

                $url = '/' . ltrim(preg_replace('/\{[^}]+\}/', '99999', $uri), '/');

                foreach (array_diff($rota->methods(), ['HEAD']) as $metodo) {
                    $this->app['auth']->forgetGuards();
                    $pedido = $papel ? $this->actingAs(User::factory()->create(['user_type' => $papel])) : $this;

                    $estado = $pedido->call($metodo, $url, ['ids' => [99999, 99998], 'search' => 'abc', 'q' => 'abc'])->getStatusCode();

                    if ($estado >= 500) {
                        $falhas[] = "{$nome}: {$metodo} {$url} → {$estado}";
                    }
                }
            }
        }

        $this->assertSame([], $falhas, "Rotas com erro 500:\n" . implode("\n", $falhas));
    }
}
