<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Avatares;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Avatares predefinidos (animais e gaming) como alternativa à foto. */
class AvataresPredefinidosTest extends TestCase
{
    use RefreshDatabase;

    public function test_todos_os_avatares_tem_imagem(): void
    {
        foreach (array_keys(Avatares::LISTA) as $id) {
            $this->assertFileExists(public_path("images/avatares/{$id}.svg"));
        }
    }

    public function test_escolher_um_avatar_aparece_no_site(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('profile.avatar.predefinido'), ['avatar_predefinido' => 'gato'])
            ->assertRedirect(route('profile.edit'));

        $this->assertSame('predefinido:gato', $user->fresh()->avatar);
        $this->actingAs($user->fresh())->get(route('profile.edit'))
            ->assertSee('images/avatares/gato.svg', false)
            ->assertSee('value="gato" class="sr-only" checked', false);
    }

    public function test_avatar_inexistente_e_recusado(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('profile.avatar.predefinido'), ['avatar_predefinido' => '../../.env'])
            ->assertSessionHasErrors('avatar_predefinido');
        $this->assertNull($user->fresh()->avatar);
    }

    public function test_trocar_foto_por_avatar_apaga_a_foto_e_o_contrario_nao_apaga_nada(): void
    {
        Storage::fake(config('filesystems.default'));
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('profile.avatar.update'), ['avatar' => UploadedFile::fake()->image('eu.png', 200, 200)]);
        $foto = $user->fresh()->avatar;
        Storage::assertExists($foto);

        $this->actingAs($user)->post(route('profile.avatar.predefinido'), ['avatar_predefinido' => 'robo']);
        Storage::assertMissing($foto);

        // Voltar a carregar uma foto não tenta apagar o avatar predefinido
        $this->actingAs($user)->post(route('profile.avatar.update'), ['avatar' => UploadedFile::fake()->image('eu2.png', 200, 200)])
            ->assertSessionHasNoErrors();
        $this->assertStringStartsWith('avatars/', $user->fresh()->avatar);

        $this->actingAs($user)->delete(route('profile.avatar.destroy'));
        $this->assertNull($user->fresh()->avatar);
    }

    public function test_url_do_avatar(): void
    {
        $this->assertStringEndsWith('/images/avatares/panda.svg', Avatares::url('predefinido:panda'));
        $this->assertStringEndsWith('/storage/avatars/x.jpg', Avatares::url('avatars/x.jpg'));
        $this->assertNull(Avatares::url('predefinido:naoexiste'));
        $this->assertNull(Avatares::url(null));
    }
}
