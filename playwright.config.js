/**
 * Testes E2E (ponta a ponta): o Playwright abre o site num Chromium a sério
 * e faz o que um utilizador faria (clicar, escrever, navegar).
 *
 *   npx playwright install chromium   (só na primeira vez)
 *   npm run test:e2e                  (corre todos)
 *   npm run test:e2e -- --ui          (modo visual, passo a passo)
 *
 * O servidor de testes arranca com as variáveis de AMBIENTE_E2E abaixo, que
 * têm prioridade sobre o .env (o Laravel nunca substitui variáveis que já
 * existem). Assim usa uma base SQLite própria (database/e2e.sqlite),
 * recriada a cada execução com o E2ESeeder, e a base MySQL não é tocada.
 */
import { defineConfig, devices } from '@playwright/test';
import fs from 'node:fs';
import path from 'node:path';

const PORTA = 8010;
const BASE_DADOS = path.resolve('database/e2e.sqlite');

const AMBIENTE_E2E = {
    APP_ENV: 'e2e',
    APP_DEBUG: 'true',
    APP_URL: `http://127.0.0.1:${PORTA}`,
    DB_CONNECTION: 'sqlite',
    DB_DATABASE: BASE_DADOS, // caminho absoluto: o "serve" corre a partir de public/
    SESSION_DRIVER: 'file',
    CACHE_STORE: 'array',
    QUEUE_CONNECTION: 'sync',
    MAIL_MAILER: 'array', // nenhum email sai durante os testes
    FILESYSTEM_DISK: 'public',
    SCOUT_DRIVER: 'collection',
    VALIDAR_EMAIL_DNS: 'false', // os emails de teste (@exemplo.pt) não têm DNS real
};

// O "migrate" do Laravel precisa que o ficheiro SQLite exista. Só se cria se
// faltar: este ficheiro é lido outra vez por cada worker, e esvaziá-lo aí
// apagava as tabelas já criadas pelo migrate:fresh
if (!fs.existsSync(BASE_DADOS)) fs.writeFileSync(BASE_DADOS, '');

export default defineConfig({
    testDir: 'tests/e2e',
    fullyParallel: false, // os testes partilham a mesma base de dados
    workers: 1,
    retries: process.env.CI ? 1 : 0,
    reporter: [['list'], ['html', { open: 'never' }]],
    use: {
        baseURL: `http://127.0.0.1:${PORTA}`,
        locale: 'pt-PT',
        // Sem animações: os testes não esperam por transições e o axe vê tudo já visível
        reducedMotion: 'reduce',
        trace: 'retain-on-failure',
        screenshot: 'only-on-failure',
        // No sandbox da nuvem o Chromium está noutra pasta; no PC usa o do "playwright install"
        launchOptions: process.env.PW_CHROMIUM ? { executablePath: process.env.PW_CHROMIUM } : {},
    },
    projects: [{ name: 'chromium', use: { ...devices['Desktop Chrome'] } }],
    webServer: {
        command: `php artisan migrate:fresh --seed --seeder=E2ESeeder --force && php artisan serve --port=${PORTA}`,
        url: `http://127.0.0.1:${PORTA}/up`,
        env: AMBIENTE_E2E,
        reuseExistingServer: false,
        timeout: 120_000,
    },
});
