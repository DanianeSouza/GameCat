<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Provas de que os problemas de gravidade baixa da auditoria foram
 * corrigidos (B1 a B11).
 */
class CorrecoesAuditoriaBaixaTest extends TestCase
{
    use RefreshDatabase;

    protected function criarEstudio(string $nome = 'Rare'): int
    {
        return DB::table('estudios')->insertGetId(['nome' => $nome, 'created_at' => now(), 'updated_at' => now()]);
    }

    protected function criarJogo(?int $estudioId = null, array $extra = []): int
    {
        return DB::table('jogos')->insertGetId(array_merge([
            'nome' => 'Sea of Thieves',
            'data_lancamento' => '2018-03-20',
            'estudio_id' => $estudioId ?? $this->criarEstudio(),
            'created_at' => now(),
            'updated_at' => now(),
        ], $extra));
    }

    protected function admin(): User
    {
        return User::factory()->create(['user_type' => User::USER_ADMIN]);
    }

    /** Imagem PNG real de 1x1 (não precisa da extensão GD). */
    protected function imagemPng(): UploadedFile
    {
        $caminho = tempnam(sys_get_temp_dir(), 'img');
        file_put_contents($caminho, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));

        return new UploadedFile($caminho, 'capa.png', 'image/png', null, true);
    }

    // ---------- Reviews: uma por utilizador e jogo ----------

    public function test_base_de_dados_impede_duas_reviews_do_mesmo_utilizador_no_mesmo_jogo(): void
    {
        $user = User::factory()->create();
        $jogoId = $this->criarJogo();
        $linha = ['jogo_id' => $jogoId, 'user_id' => $user->id, 'rating' => 4, 'created_at' => now(), 'updated_at' => now()];

        DB::table('reviews')->insert($linha);

        $this->expectException(UniqueConstraintViolationException::class);
        DB::table('reviews')->insert($linha);
    }

    public function test_avaliar_de_novo_atualiza_a_review_existente(): void
    {
        $user = User::factory()->create();
        $jogoId = $this->criarJogo();

        $this->actingAs($user)->post(route('reviews.store', $jogoId), ['rating' => 3]);
        $this->actingAs($user)->post(route('reviews.store', $jogoId), ['rating' => 5]);

        $this->assertEquals(1, DB::table('reviews')->where('jogo_id', $jogoId)->count());
        $this->assertEquals(5, DB::table('reviews')->where('jogo_id', $jogoId)->value('rating'));
    }

    // ---------- Denúncias ----------

    public function test_nao_pode_denunciar_a_propria_review(): void
    {
        $user = User::factory()->create();
        $reviewId = DB::table('reviews')->insertGetId([
            'jogo_id' => $this->criarJogo(), 'user_id' => $user->id, 'rating' => 2,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($user)->post(route('denuncias.store', $reviewId), ['motivo' => 'Spam']);

        $this->assertEquals(0, DB::table('denuncias')->count());
    }

    // ---------- Validações ----------

    public function test_pegi_invalido_e_rejeitado(): void
    {
        $this->actingAs($this->admin())
            ->post(route('jogos.store'), [
                'nome' => 'Halo',
                'data_lancamento' => '2021-12-08',
                'estudio_id' => $this->criarEstudio(),
                'pegi' => '99',
            ])
            ->assertSessionHasErrors('pegi');
    }

    public function test_registo_rejeita_password_fraca(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Ana',
            'email' => 'ana@example.com',
            'password' => 'abcdefgh',
            'password_confirmation' => 'abcdefgh',
            'termos' => '1',
            ...$this->camposAntiBot(),
        ])->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'ana@example.com']);
    }

    public function test_pesquisa_trata_percentagem_como_texto(): void
    {
        $this->criarJogo(null, ['nome' => 'Forza Horizon']);

        // "%%%" devolvia todos os jogos; agora procura o carácter literal
        $this->get(route('jogos.index', ['search' => '%%%']))
            ->assertOk()
            ->assertDontSee('Forza Horizon');
    }

    // ---------- Edição e ficheiros ----------

    public function test_editar_jogo_volta_ao_estudio_novo(): void
    {
        $antigo = $this->criarEstudio('Rare');
        $novo = $this->criarEstudio('Playground');
        $jogoId = $this->criarJogo($antigo);

        $this->actingAs($this->admin())
            ->put(route('jogos.update', $jogoId), [
                'nome' => 'Sea of Thieves',
                'data_lancamento' => '2018-03-20',
                'estudio_id' => $novo,
            ])
            ->assertRedirect(route('jogos.porEstudio', $novo));
    }

    public function test_trocar_capa_apaga_a_antiga(): void
    {
        Storage::fake(config('filesystems.default'));
        Storage::put('jogos/antiga.png', 'x');
        $estudioId = $this->criarEstudio();
        $jogoId = $this->criarJogo($estudioId, ['capa' => 'jogos/antiga.png']);

        $this->actingAs($this->admin())->put(route('jogos.update', $jogoId), [
            'nome' => 'Sea of Thieves',
            'data_lancamento' => '2018-03-20',
            'estudio_id' => $estudioId,
            'capa' => $this->imagemPng(),
        ]);

        Storage::assertMissing('jogos/antiga.png');
    }

    public function test_eliminar_jogo_apaga_capa_e_galeria(): void
    {
        Storage::fake(config('filesystems.default'));
        Storage::put('jogos/capa.png', 'x');
        Storage::put('jogos/galeria/1.png', 'x');
        $jogoId = $this->criarJogo(null, ['capa' => 'jogos/capa.png']);
        DB::table('imagens_jogo')->insert([
            'jogo_id' => $jogoId, 'caminho' => 'jogos/galeria/1.png', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($this->admin())->delete(route('jogos.destroy', $jogoId));

        Storage::assertMissing('jogos/capa.png');
        Storage::assertMissing('jogos/galeria/1.png');
    }

    // ---------- Páginas e cabeçalhos ----------

    public function test_pagina_inexistente_devolve_404(): void
    {
        $this->get('/pagina-que-nao-existe')->assertNotFound();
    }

    public function test_respostas_trazem_cabecalhos_de_seguranca(): void
    {
        $this->get(route('home'))
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy');
    }

    public function test_perfil_publico_nao_mostra_o_papel(): void
    {
        $moderador = User::factory()->create(['user_type' => User::USER_MODERATOR, 'name' => 'Rita']);

        $this->actingAs(User::factory()->create())->get(route('users.perfil', $moderador->id))
            ->assertOk()
            ->assertSee('Rita')
            ->assertDontSee('Moderador');
    }
}
