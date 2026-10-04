<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * "php artisan db:seed" já não cria estúdios e jogos inventados.
 *
 * O catálogo vem de dados reais da API RAWG:
 *   php artisan jogos:importar
 * (ver app/Console/Commands/ImportarJogos.php e o README).
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->command?->info('Para preencher o catálogo corre: php artisan jogos:importar');
    }
}
