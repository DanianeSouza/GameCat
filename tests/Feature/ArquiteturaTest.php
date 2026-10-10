<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\InteracoesService;
use App\Support\ExportadorCsv;
use App\Support\Ficheiros;
use App\Support\Mascara;
use App\Support\Texto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Testes da reorganização em camadas (Requests → Controllers → Services /
 * Queries) e das peças partilhadas em app/Support e nos Gates.
 */
class ArquiteturaTest extends TestCase
{
    use RefreshDatabase;

    protected function criarJogo(): int
    {
        $estudioId = DB::table('estudios')->insertGetId(['nome' => 'Rare', 'created_at' => now(), 'updated_at' => now()]);

        return DB::table('jogos')->insertGetId([
            'nome' => 'Sea of Thieves', 'data_lancamento' => '2018-03-20', 'estudio_id' => $estudioId,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    protected function criarReview(int $jogoId, int $autorId): int
    {
        return DB::table('reviews')->insertGetId([
            'jogo_id' => $jogoId, 'user_id' => $autorId, 'rating' => 4, 'comentario' => 'Bom jogo',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    // ---------- Regra de arquitetura ----------

    public function test_controllers_nao_escrevem_diretamente_na_base_de_dados(): void
    {
        // Escritas (insert/update/delete) pertencem aos Services
        $violacoes = [];
        foreach (glob(app_path('Http/Controllers/{,Api/}*.php'), GLOB_BRACE) as $ficheiro) {
            $codigo = file_get_contents($ficheiro);
            if (preg_match('/DB::table\([^;]*->(insert|insertGetId|update|delete)\(/s', $codigo)) {
                $violacoes[] = basename($ficheiro);
            }
        }

        $this->assertSame([], $violacoes, 'Estes controllers escrevem na BD em vez de usar um Service: ' . implode(', ', $violacoes));
    }

    public function test_so_queries_e_services_acedem_a_base_de_dados(): void
    {
        // Leituras pertencem a app/Queries e escritas a app/Services. A única
        // exceção é o registo de auditoria, chamado pelos serviços como um log.
        // Os caminhos usam sempre "/" para o teste funcionar também no Windows.
        $raiz = str_replace('\\', '/', app_path()) . '/';
        $excecoes = ['Support/Auditoria.php'];

        $comDb = collect(new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(app_path())))
            ->filter(fn (\SplFileInfo $f) => $f->getExtension() === 'php')
            ->mapWithKeys(fn (\SplFileInfo $f) => [str_replace($raiz, '', str_replace('\\', '/', $f->getPathname())) => $f->getPathname()])
            ->reject(fn (string $caminho, string $relativo) => str_starts_with($relativo, 'Queries/') || str_starts_with($relativo, 'Services/') || in_array($relativo, $excecoes, true))
            // Só código: "DB::" num comentário não conta
            ->filter(fn (string $caminho) => preg_match('/^(?!\s*(\*|\/\/)).*\bDB::/m', file_get_contents($caminho)))
            ->keys()
            ->all();

        $this->assertSame([], $comDb, 'Usam DB:: fora de Queries/Services: ' . implode(', ', $comDb));
    }

    // ---------- Gates: o botão aparece a quem pode usá-lo ----------

    public function test_moderador_ve_e_usa_o_botao_de_apagar_review_de_outra_pessoa(): void
    {
        $jogoId = $this->criarJogo();
        $reviewId = $this->criarReview($jogoId, User::factory()->create()->id);
        $moderador = User::factory()->create(['user_type' => User::USER_MODERATOR]);

        $this->actingAs($moderador)->get(route('jogos.show', $jogoId))->assertSee('Apagar review');
        $this->actingAs($moderador)->delete(route('reviews.destroy', $reviewId))->assertRedirect();

        $this->assertDatabaseMissing('reviews', ['id' => $reviewId]);
        $this->assertDatabaseHas('registos_auditoria', ['acao' => 'review.apagada_por_moderacao']);
    }

    public function test_utilizador_normal_nao_ve_nem_consegue_apagar_review_de_outra_pessoa(): void
    {
        $jogoId = $this->criarJogo();
        $reviewId = $this->criarReview($jogoId, User::factory()->create()->id);
        $normal = User::factory()->create();

        $this->actingAs($normal)->get(route('jogos.show', $jogoId))->assertDontSee('Apagar review');
        $this->actingAs($normal)->delete(route('reviews.destroy', $reviewId))->assertForbidden();

        $this->assertDatabaseHas('reviews', ['id' => $reviewId]);
    }

    public function test_botao_denunciar_nao_aparece_na_propria_review(): void
    {
        $autor = User::factory()->create();
        $jogoId = $this->criarJogo();
        $this->criarReview($jogoId, $autor->id);

        $this->actingAs($autor)->get(route('jogos.show', $jogoId))->assertDontSee('Denunciar review de');
        $this->actingAs(User::factory()->create())->get(route('jogos.show', $jogoId))->assertSee('Denunciar review de');
    }

    public function test_moderador_apaga_resposta_de_outra_pessoa_e_fica_na_auditoria(): void
    {
        $reviewId = $this->criarReview($this->criarJogo(), User::factory()->create()->id);
        $respostaId = DB::table('respostas_review')->insertGetId([
            'review_id' => $reviewId, 'user_id' => User::factory()->create()->id, 'comentario' => 'x',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs(User::factory()->create(['user_type' => User::USER_MODERATOR]))
            ->delete(route('respostas.destroy', $respostaId));

        $this->assertDatabaseMissing('respostas_review', ['id' => $respostaId]);
        $this->assertDatabaseHas('registos_auditoria', ['acao' => 'resposta.apagada_por_moderacao']);
    }

    public function test_mudar_para_o_mesmo_papel_nao_diz_que_o_utilizador_nao_existe(): void
    {
        $alvo = User::factory()->create(['user_type' => User::USER_NORMAL]);

        $this->actingAs(User::factory()->create(['user_type' => User::USER_ADMIN]))
            ->put(route('admin.users.updateRole', $alvo->id), ['user_type' => User::USER_NORMAL])
            ->assertSessionHas('message', 'Papel atualizado com sucesso!');
    }

    // ---------- Segurança do CSV ----------

    public function test_csv_neutraliza_formulas(): void
    {
        $this->assertSame("'=HYPERLINK(\"http://mau.example\")", ExportadorCsv::celulaSegura('=HYPERLINK("http://mau.example")'));
        $this->assertSame("'+351", ExportadorCsv::celulaSegura('+351'));
        $this->assertSame('Halo', ExportadorCsv::celulaSegura('Halo'));
        $this->assertSame(42, ExportadorCsv::celulaSegura(42));
    }

    public function test_export_de_utilizadores_nao_deixa_executar_formulas_no_excel(): void
    {
        User::factory()->create(['name' => '=1+1']);

        $csv = $this->actingAs(User::factory()->create(['user_type' => User::USER_ADMIN]))
            ->get(route('admin.users.export'))
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString("'=1+1", $csv);
    }

    // ---------- Peças de app/Support ----------

    public function test_favorito_liga_e_depois_desliga(): void
    {
        $chave = ['jogo_id' => $this->criarJogo(), 'user_id' => User::factory()->create()->id];

        $interacoes = app(InteracoesService::class);

        $this->assertTrue($interacoes->favorito($chave['jogo_id'], $chave['user_id']));
        $this->assertDatabaseHas('favoritos', $chave);

        $this->assertFalse($interacoes->favorito($chave['jogo_id'], $chave['user_id']));
        $this->assertDatabaseMissing('favoritos', $chave);
    }

    public function test_plurais_e_tempo_decorrido(): void
    {
        $this->assertSame('1 jogo', Texto::contar(1, 'jogo'));
        $this->assertSame('3 seguidores', Texto::contar(3, 'seguidor', 'seguidores'));

        app()->setLocale('pt');
        $this->assertSame('há 3 dias', Texto::haQuanto(now()->subDays(3)));
        $this->assertSame('', Texto::haQuanto(null));
    }

    public function test_mascara_de_email(): void
    {
        $this->assertSame('jo*********@gmail.com', Mascara::email('joana.silva@gmail.com'));
        $this->assertSame('a@x.pt', Mascara::email('a@x.pt'));
    }

    public function test_ficheiro_novo_e_apagado_se_a_gravacao_falhar(): void
    {
        Storage::fake(config('filesystems.default'));
        Storage::put('jogos/antiga.png', 'x');
        $guardado = null;

        try {
            Ficheiros::substituir(UploadedFile::fake()->create('capa.png', 10, 'image/png'), 'jogos/antiga.png', 'jogos',
                function (?string $caminho) use (&$guardado) {
                    $guardado = $caminho;
                    throw new \RuntimeException('falha na base de dados');
                });
        } catch (\RuntimeException) {
        }

        Storage::assertMissing($guardado);         // o novo não fica órfão
        Storage::assertExists('jogos/antiga.png'); // o antigo continua lá
    }
}
