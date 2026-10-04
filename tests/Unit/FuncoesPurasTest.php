<?php

namespace Tests\Unit;

use App\Services\Rawg\ImportadorRawg;
use App\Support\Badges;
use App\Support\Mascara;
use App\Support\Pesquisa;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Testes unitários: funções que não precisam da base de dados nem do
 * Laravel a arrancar (são os mais rápidos da bateria).
 */
class FuncoesPurasTest extends TestCase
{
    /** @return array<string, array{0: string, 1: bool, 2: string|null}> */
    public static function urls(): array
    {
        return [
            'vídeo https' => ['https://media.rawg.io/t.mp4', false, 'https://media.rawg.io/t.mp4'],
            'vídeo por http' => ['http://media.rawg.io/t.mp4', false, null],
            'loja por http' => ['http://loja.pt/jogo', true, 'http://loja.pt/jogo'],
            'javascript num link' => ['javascript:alert(1)', true, null],
            'data: num vídeo' => ['data:text/html,oi', false, null],
            'texto qualquer' => ['não é um url', true, null],
        ];
    }

    #[DataProvider('urls')]
    public function test_so_guarda_urls_web(string $url, bool $aceitarHttp, ?string $esperado): void
    {
        $this->assertSame($esperado, ImportadorRawg::urlSegura($url, $aceitarHttp));
    }

    public function test_url_demasiado_comprido_e_recusado(): void
    {
        $this->assertNull(ImportadorRawg::urlSegura('https://x.pt/' . str_repeat('a', 600)));
    }

    public function test_pesquisa_escapa_os_curingas_do_like(): void
    {
        $this->assertSame('100!% real!_jogo!!', Pesquisa::escapar('100% real_jogo!'));
    }

    public function test_mascara_esconde_o_email_mas_mantem_o_dominio(): void
    {
        $this->assertSame('jo*********@gmail.com', Mascara::email('joana.silva@gmail.com'));
    }

    public function test_badges_dependem_das_estatisticas(): void
    {
        $this->assertSame([], Badges::calcular([]));

        $nomes = array_column(Badges::calcular(['reviews' => 5, 'favoritos' => 5]), 'nome');
        $this->assertContains('Primeira Review', $nomes);
        $this->assertContains('Crítico', $nomes);
        $this->assertContains('Colecionador', $nomes);
        $this->assertNotContains('Crítico Experiente', $nomes);
    }

    public function test_contar_escreve_o_numero_com_singular_ou_plural(): void
    {
        $this->assertSame('1 jogo', \App\Support\Texto::contar(1, 'jogo'));
        $this->assertSame('0 jogos', \App\Support\Texto::contar(0, 'jogo'));
        $this->assertSame('3 denúncias', \App\Support\Texto::contar('3', 'denúncia'));
        $this->assertSame('2 seguidores', \App\Support\Texto::contar(2, 'seguidor', 'seguidores'));
    }
}
