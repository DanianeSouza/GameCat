<?php

use Illuminate\Support\Facades\Schedule;

/*
 * Tarefas agendadas. Em produção, o servidor corre a cada minuto:
 *   * * * * * cd /caminho/do/projeto && php artisan schedule:run
 * (em desenvolvimento: php artisan schedule:work)
 *
 * Os comandos do projeto (jogos:importar, jogos:extras, imagens:limpar-orfas,
 * dados:limpar...) estão em app/Console/Commands.
 */

// Pedidos de password expirados e pontuações antigas do ranking
Schedule::command('dados:limpar')->dailyAt('04:10');

// Links de "esqueci-me da password" expirados (tabela do Laravel)
Schedule::command('auth:clear-resets')->dailyAt('04:20');

// Tokens da API expirados (Sanctum)
Schedule::command('sanctum:prune-expired --hours=24')->dailyAt('04:30');

// Imagens que já não pertencem a nenhum jogo, estúdio ou utilizador
Schedule::command('imagens:limpar-orfas')->weeklyOn(0, '05:00');
