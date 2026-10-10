<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\Imagens;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

/**
 * Dados fixos para os testes E2E (tests/e2e). Só corre na base SQLite
 * de testes (ver playwright.config.js), nunca na MySQL.
 *
 * As capas são imagens geradas aqui com GD (uma cor por jogo), para os
 * testes não dependerem da RAWG nem da internet.
 */
class E2ESeeder extends Seeder
{
    /** Conta usada pelos testes de login (valores só de teste). */
    public const EMAIL = 'e2e@xboxcrm.test';

    public const PASSWORD = 'XboxE2e2026';

    /** Conta ainda por confirmar (teste dos separadores na confirmação do email). */
    public const EMAIL_POR_CONFIRMAR = 'e2e-novo@xboxcrm.test';

    /** nome, estúdio, género, PEGI, data, cor da capa, plataformas (slugs), editora, lojas (slugs) */
    private const JOGOS = [
        ['Forza Horizon 5', 'Playground Games', 'Corrida', '3', '2021-11-09', [0, 140, 255], ['xbox-series-x', 'pc'], 'Xbox Game Studios', ['steam', 'xbox-store']],
        ['Halo Infinite', '343 Industries', 'Tiro', '16', '2021-12-08', [20, 160, 90], ['xbox-series-x', 'xbox-one', 'pc'], 'Xbox Game Studios', ['steam', 'xbox-store']],
        ['Sea of Thieves', 'Rare', 'Aventura', '12', '2018-03-20', [10, 120, 140], ['xbox-series-x', 'pc', 'playstation5'], 'Xbox Game Studios', ['steam', 'playstation-store']],
        ['Banjo-Kazooie', 'Rare', 'Plataformas', '3', '1998-06-29', [230, 160, 20], ['nintendo-switch', 'xbox-one'], 'Nintendo', ['nintendo']],
        ['Gears 5', 'The Coalition', 'Tiro', '18', '2019-09-10', [180, 30, 30], ['xbox-one', 'pc'], 'Xbox Game Studios', ['steam']],
        ['Minecraft', 'Mojang Studios', 'Arcade', '7', '2011-11-18', [90, 160, 60], ['android', 'ios', 'pc', 'playstation4', 'nintendo-switch'], 'Mojang Studios', ['google-play', 'apple-appstore']],
    ];

    private const LOJAS = [
        'steam' => 'Steam', 'xbox-store' => 'Xbox Store', 'playstation-store' => 'PlayStation Store',
        'nintendo' => 'Nintendo Store', 'google-play' => 'Google Play', 'apple-appstore' => 'App Store',
    ];

    public function run(): void
    {
        // forceCreate: user_type e email_verified_at não são "fillable" (de propósito)
        User::forceCreate([
            'name' => 'Rita Teste',
            'email' => self::EMAIL,
            'password' => Hash::make(self::PASSWORD),
            'email_verified_at' => now(),
            'user_type' => User::USER_NORMAL,
        ]);
        User::forceCreate([
            'name' => 'Tiago Novo',
            'email' => self::EMAIL_POR_CONFIRMAR,
            'password' => Hash::make(self::PASSWORD),
            'termos_aceites_em' => now(),
            'user_type' => User::USER_NORMAL,
        ]);

        Storage::deleteDirectory('e2e');

        foreach (self::LOJAS as $slug => $nomeLoja) {
            DB::table('lojas')->insert(['nome' => $nomeLoja, 'slug' => $slug, 'created_at' => now(), 'updated_at' => now()]);
        }

        foreach (self::JOGOS as $i => [$nome, $estudio, $genero, $pegi, $data, $cor, $plataformas, $editora, $lojas]) {
            $estudioId = DB::table('estudios')->where('nome', $estudio)->value('id')
                ?? DB::table('estudios')->insertGetId(['nome' => $estudio, 'created_at' => now(), 'updated_at' => now()]);

            $capa = $this->gerarCapa("e2e/capa-{$i}.jpg", $cor);

            $jogoId = DB::table('jogos')->insertGetId([
                'nome' => $nome,
                'descricao' => "Descrição de teste de {$nome}.",
                'estudio_id' => $estudioId,
                'genero' => $genero,
                'pegi' => $pegi,
                'data_lancamento' => $data,
                'capa' => $capa,
                'cor' => Imagens::corDominante($capa),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Plataformas base (criadas pela migration), editora e lojas
            foreach (DB::table('plataformas')->whereIn('slug', $plataformas)->pluck('id') as $plataformaId) {
                DB::table('jogo_plataforma')->insert(['jogo_id' => $jogoId, 'plataforma_id' => $plataformaId]);
            }
            $editoraId = DB::table('editoras')->where('nome', $editora)->value('id')
                ?? DB::table('editoras')->insertGetId(['nome' => $editora, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('jogo_editora')->insert(['jogo_id' => $jogoId, 'editora_id' => $editoraId]);
            foreach (DB::table('lojas')->whereIn('slug', $lojas)->pluck('id') as $lojaId) {
                DB::table('jogo_loja')->insert(['jogo_id' => $jogoId, 'loja_id' => $lojaId]);
            }
        }
    }

    /** Imagem 16:9 com um gradiente da cor dada. */
    private function gerarCapa(string $caminho, array $rgb): string
    {
        $imagem = imagecreatetruecolor(640, 360);
        for ($x = 0; $x < 640; $x++) {
            $f = 1 - $x / 900;
            $linha = imagecolorallocate($imagem, (int) ($rgb[0] * $f), (int) ($rgb[1] * $f), (int) ($rgb[2] * $f));
            imageline($imagem, $x, 0, $x, 359, $linha);
        }
        ob_start();
        imagejpeg($imagem, null, 80);
        Storage::put($caminho, ob_get_clean());
        imagedestroy($imagem);

        return $caminho;
    }
}
