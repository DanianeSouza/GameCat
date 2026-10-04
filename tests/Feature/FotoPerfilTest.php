<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Foto de perfil (página "O Meu Perfil").
 */
class FotoPerfilTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(config('filesystems.default'));
    }

    /**
     * PNG real de 1x1 píxel. Não usa UploadedFile::fake()->image() porque
     * essa função precisa da extensão GD do PHP, que nem sempre está ativa
     * no Windows.
     */
    protected function imagemPng(string $nome = 'foto.png'): UploadedFile
    {
        $caminho = tempnam(sys_get_temp_dir(), 'avatar');
        file_put_contents($caminho, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='
        ));

        return new UploadedFile($caminho, $nome, 'image/png', null, true);
    }

    public function test_utilizador_consegue_carregar_uma_foto_de_perfil(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('profile.avatar.update'), [
            'avatar' => $this->imagemPng(),
        ]);

        $response->assertSessionHasNoErrors();
        $user->refresh();
        $this->assertNotNull($user->avatar);
        Storage::disk(config('filesystems.default'))->assertExists($user->avatar);
    }

    public function test_foto_nova_substitui_e_apaga_a_antiga(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('profile.avatar.update'), ['avatar' => $this->imagemPng('a.png')]);
        $fotoAntiga = $user->fresh()->avatar;

        $this->actingAs($user)->post(route('profile.avatar.update'), ['avatar' => $this->imagemPng('b.png')]);
        $fotoNova = $user->fresh()->avatar;

        $this->assertNotEquals($fotoAntiga, $fotoNova);
        Storage::disk(config('filesystems.default'))->assertMissing($fotoAntiga);
        Storage::disk(config('filesystems.default'))->assertExists($fotoNova);
    }

    public function test_ficheiro_que_nao_e_imagem_e_recusado(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('profile.avatar.update'), [
            'avatar' => UploadedFile::fake()->create('documento.pdf', 50, 'application/pdf'),
        ]);

        $response->assertSessionHasErrors('avatar');
        $this->assertNull($user->fresh()->avatar);
    }

    public function test_remover_foto_volta_a_inicial(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('profile.avatar.update'), ['avatar' => $this->imagemPng()]);
        $foto = $user->fresh()->avatar;

        $this->actingAs($user)->delete(route('profile.avatar.destroy'));

        $this->assertNull($user->fresh()->avatar);
        Storage::disk(config('filesystems.default'))->assertMissing($foto);
    }

    public function test_visitante_nao_pode_carregar_foto(): void
    {
        $response = $this->post(route('profile.avatar.update'), ['avatar' => $this->imagemPng()]);

        $response->assertRedirect(route('login'));
    }
}
