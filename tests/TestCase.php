<?php

namespace Tests;

use App\Http\Middleware\ProtecaoFormulariosPublicos;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Crypt;

abstract class TestCase extends BaseTestCase
{
    /**
     * As views carregam o CSS e o JS através do Vite (@vite). Nos testes não
     * existe public/build/manifest.json nem servidor do Vite a correr, por
     * isso desligamos o Vite: as páginas renderizam na mesma, só sem as tags
     * <link>/<script> dos assets.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    /**
     * Campos que o formulário de registo traz para travar bots
     * (ProtecaoFormulariosPublicos): armadilha vazia e formulário aberto
     * "há um minuto", como faria uma pessoa.
     *
     * @return array<string, string>
     */
    protected function camposAntiBot(int $segundosDesdeAbertura = 60): array
    {
        return [
            ProtecaoFormulariosPublicos::CAMPO_ARMADILHA => '',
            ProtecaoFormulariosPublicos::CAMPO_TEMPO => Crypt::encryptString((string) (now()->timestamp - $segundosDesdeAbertura)),
        ];
    }
}
