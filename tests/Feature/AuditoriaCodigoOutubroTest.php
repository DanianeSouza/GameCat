<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\RankingService;
use App\Support\Imagens;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Correções da auditoria de código (fugas de informação e arquitetura).
 */
class AuditoriaCodigoOutubroTest extends TestCase
{
    use RefreshDatabase;

    private function jogo(): int
    {
        $estudio = DB::table('estudios')->insertGetId(['nome' => 'Rare', 'rawg_id' => 5, 'created_at' => now(), 'updated_at' => now()]);

        return DB::table('jogos')->insertGetId([
            'nome' => 'Sea of Thieves', 'estudio_id' => $estudio, 'data_lancamento' => '2018-03-20', 'rawg_id' => 1234,
            'capa' => 'jogos/capa.jpg', 'popularidade' => 999, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_api_so_devolve_os_campos_combinados(): void
    {
        $id = $this->jogo();
        $token = User::factory()->create()->createToken('t')->plainTextToken;

        $jogo = $this->withToken($token)->getJson("/api/jogos/{$id}")->assertOk()->json();
        $this->assertSame(['id', 'nome', 'descricao', 'data_lancamento', 'genero', 'pegi', 'metacritic', 'capa', 'estudio', 'plataformas'], array_keys($jogo));
        $this->assertStringStartsWith('http', $jogo['capa']); // endereço público, não o caminho no disco
        $this->assertSame('Rare', $jogo['estudio']['nome']);

        $lista = $this->withToken($token)->getJson('/api/jogos')->assertOk()->json('data.0');
        $this->assertArrayNotHasKey('rawg_id', $lista);
        $this->assertArrayNotHasKey('popularidade', $lista);

        $estudio = $this->withToken($token)->getJson('/api/estudios')->json('data.0');
        $this->assertSame(['id', 'nome', 'localizacao', 'logo'], array_keys($estudio));
    }

    public function test_ranking_nao_mostra_contas_suspensas(): void
    {
        $suspenso = User::factory()->create(['name' => 'Batoteiro', 'suspenso_em' => now(), 'motivo_suspensao' => 'Batota']);
        $normal = User::factory()->create(['name' => 'Jogadora']);
        app(RankingService::class)->guardar($suspenso->id, 'corredor', 9000);
        app(RankingService::class)->guardar($normal->id, 'corredor', 100);

        $nomes = array_column($this->actingAs($normal)->getJson(route('descanso.ranking', 'corredor'))->json('top'), 'nome');
        $this->assertSame(['Jogadora'], $nomes);
    }

    public function test_perfil_de_conta_suspensa_nao_existe_e_nao_se_pode_seguir(): void
    {
        $suspenso = User::factory()->create(['suspenso_em' => now(), 'motivo_suspensao' => 'Spam']);
        $eu = User::factory()->create();

        $this->actingAs($eu)->get(route('users.perfil', $suspenso->id))->assertNotFound();
        $this->actingAs($eu)->post(route('users.seguir', $suspenso->id))->assertNotFound();
    }

    public function test_apagar_a_pedido_tira_o_nome_da_auditoria(): void
    {
        $alvo = User::factory()->create(['name' => 'Joana Pires']);
        $admin = User::factory()->create(['user_type' => User::USER_ADMIN]);
        DB::table('registos_auditoria')->insert(['user_id' => $admin->id, 'acao' => 'teste', 'detalhes' => 'Antigo: Joana Pires fez algo', 'created_at' => now()]);

        $this->actingAs($admin)->delete(route('admin.users.anonimizar', $alvo->id));

        $this->assertDatabaseMissing('registos_auditoria', ['detalhes' => 'Antigo: Joana Pires fez algo']);
        $this->assertDatabaseHas('registos_auditoria', ['detalhes' => 'Antigo: Utilizador removido fez algo']);
    }

    public function test_fotos_enviadas_perdem_os_metadados(): void
    {
        Storage::fake(config('filesystems.default'));
        // JPEG com um bloco EXIF/APP1 falso com "GPS" lá dentro
        $imagem = imagecreatetruecolor(4, 4);
        ob_start();
        imagejpeg($imagem);
        $jpeg = ob_get_clean();
        $exif = "\xFF\xE1" . pack('n', 18) . "Exif\0\0GPS-LISBOA";
        $comExif = substr($jpeg, 0, 2) . $exif . substr($jpeg, 2);
        Storage::put('avatars/foto.jpg', $comExif);

        Imagens::limparMetadados('avatars/foto.jpg');

        $this->assertStringNotContainsString('GPS-LISBOA', Storage::get('avatars/foto.jpg'));
        $this->assertNotFalse(@imagecreatefromstring(Storage::get('avatars/foto.jpg')));
    }

    public function test_login_tem_limite_por_ip_mesmo_com_emails_diferentes(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->post(route('login'), ['email' => "pessoa{$i}@exemplo.pt", 'password' => 'errada']);
        }

        $this->post(route('login'), ['email' => 'outra@exemplo.pt', 'password' => 'errada'])->assertStatus(429);
    }
}
