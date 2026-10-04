<?php

namespace App\Services;

use App\Support\PesquisasRecentes;

/**
 * Escritas no histórico de pesquisa (guardar e apagar). A leitura
 * (PesquisasRecentes::listar) é usada diretamente pelas vistas e consultas.
 */
class PesquisasRecentesService
{
    public function guardar(int $userId, string $termo): void
    {
        PesquisasRecentes::guardar($userId, $termo);
    }

    public function limpar(int $userId): void
    {
        PesquisasRecentes::limpar($userId);
    }
}
