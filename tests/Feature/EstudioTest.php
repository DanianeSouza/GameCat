<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EstudioTest extends TestCase
{
    use RefreshDatabase;

    protected function criarEstudio(string $nome = 'Rare'): int
    {
        return DB::table('estudios')->insertGetId([
            'nome' => $nome,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_qualquer_pessoa_ve_a_lista_de_estudios(): void
    {
        $this->criarEstudio();

        $response = $this->get(route('estudios.index'));

        $response->assertStatus(200);
        $response->assertSee('Rare');
    }

    public function test_pesquisa_com_uma_letra_so_e_ignorada(): void
    {
        $this->criarEstudio('Rare');
        $this->criarEstudio('Mojang Studios');

        $response = $this->get(route('estudios.index', ['search' => 'r']));

        $response->assertSee('Rare');
        $response->assertSee('Mojang Studios');
    }

    public function test_pesquisa_com_tres_letras_filtra_pelo_inicio_do_nome(): void
    {
        $this->criarEstudio('Rare');
        $this->criarEstudio('Mojang Studios');

        $response = $this->get(route('estudios.index', ['search' => 'Rar']));

        $response->assertSee('Rare');
        $response->assertDontSee('Mojang Studios');
    }

    public function test_visitante_e_redirecionado_ao_tentar_criar_estudio(): void
    {
        $response = $this->get(route('estudios.create'));

        $response->assertRedirect(route('login'));
    }

    public function test_utilizador_normal_nao_pode_criar_estudio(): void
    {
        $user = User::factory()->create(['user_type' => User::USER_NORMAL]);

        $response = $this->actingAs($user)->get(route('estudios.create'));

        $response->assertStatus(403);
    }

    public function test_admin_consegue_criar_estudio(): void
    {
        $admin = User::factory()->create(['user_type' => User::USER_ADMIN]);

        $this->actingAs($admin)->post(route('estudios.store'), [
            'nome' => 'Novo Estúdio',
        ]);

        $this->assertDatabaseHas('estudios', ['nome' => 'Novo Estúdio']);
    }

    public function test_editar_estudio_inexistente_da_404(): void
    {
        $admin = User::factory()->create(['user_type' => User::USER_ADMIN]);

        $response = $this->actingAs($admin)->get(route('estudios.edit', 99999));

        $response->assertStatus(404);
    }

    public function test_upload_de_logo_recusa_ficheiro_que_nao_e_imagem(): void
    {
        $admin = User::factory()->create(['user_type' => User::USER_ADMIN]);
        $ficheiro = UploadedFile::fake()->create('logo.svg', 10, 'image/svg+xml');

        $response = $this->actingAs($admin)->post(route('estudios.store'), [
            'nome' => 'Estúdio Com Logo Inválido',
            'logo' => $ficheiro,
        ]);

        $response->assertSessionHasErrors('logo');
        $this->assertDatabaseMissing('estudios', ['nome' => 'Estúdio Com Logo Inválido']);
    }
}
