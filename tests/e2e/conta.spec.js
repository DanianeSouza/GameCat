// @ts-check
/**
 * Fluxos com sessão iniciada: login, favoritos, review e logout.
 * A conta vem do E2ESeeder (valores só de teste).
 */
import { test, expect } from '@playwright/test';

const EMAIL = 'e2e@xboxcrm.test';
const PASSWORD = 'XboxE2e2026';

/** @param {import('@playwright/test').Page} page */
async function entrar(page) {
    await page.goto('/login');
    await page.getByLabel('Email').fill(EMAIL);
    await page.getByLabel('Password').fill(PASSWORD);
    await page.getByRole('button', { name: /entrar/i }).click();
    await expect(page).toHaveURL(/\/dashboard$/);
}

test('login com dados errados mostra erro e não entra', async ({ page }) => {
    await page.goto('/login');
    await page.getByLabel('Email').fill(EMAIL);
    await page.getByLabel('Password').fill('password-errada');
    await page.getByRole('button', { name: /entrar/i }).click();

    await expect(page).toHaveURL(/\/login$/);
    await expect(page.getByRole('alert').or(page.locator('.field-error')).first()).toBeVisible();
});

test('adiciona e remove um jogo dos favoritos', async ({ page }) => {
    await entrar(page);
    await page.goto('/jogos');
    await page.getByRole('link', { name: /Halo Infinite/ }).first().click();

    await page.getByRole('button', { name: 'Adicionar aos favoritos' }).click();
    await expect(page.getByRole('button', { name: 'Nos favoritos' })).toHaveAttribute('aria-pressed', 'true');

    // Aparece no dashboard
    await page.goto('/dashboard');
    await expect(page.getByRole('link', { name: 'Halo Infinite' })).toBeVisible();

    await page.getByRole('link', { name: 'Halo Infinite' }).click();
    await page.getByRole('button', { name: 'Nos favoritos' }).click();
    await expect(page.getByRole('button', { name: 'Adicionar aos favoritos' })).toHaveAttribute('aria-pressed', 'false');
});

test('escreve uma review e ela aparece na ficha e nas estatísticas', async ({ page }) => {
    await entrar(page);
    await page.goto('/jogos');
    await page.getByRole('link', { name: /Forza Horizon 5/ }).first().click();

    await page.locator('label[for="rating-4"]').click();
    await page.getByLabel('Comentário (opcional)').fill('Corridas lindas no México.');
    await page.getByRole('button', { name: 'Publicar Avaliação' }).click();

    await expect(page.getByRole('paragraph').filter({ hasText: 'Corridas lindas no México.' })).toBeVisible();
    await expect(page.getByRole('button', { name: 'Atualizar Avaliação' })).toBeVisible();

    await page.goto('/estatisticas');
    await expect(page.getByRole('region', { name: 'Avaliações da comunidade' })).not.toContainText('Ainda não há reviews');
});

test('compara dois jogos escolhidos nas capas', async ({ page }) => {
    await entrar(page);
    await page.goto('/jogos');

    // O botão é o <label>; a caixa de seleção real está escondida dentro dele
    await page.getByTitle('Comparar Halo Infinite').click();
    await page.getByTitle('Comparar Gears 5').click();
    await expect(page.getByLabel('Comparar Halo Infinite')).toBeChecked();

    // A barra flutuante mostra quantos foram escolhidos
    const barra = page.getByRole('region', { name: 'Jogos escolhidos para comparar' });
    await expect(barra).toContainText('2 de 4');
    await barra.getByRole('button', { name: 'Comparar' }).click();

    await expect(page).toHaveURL(/\/jogos\/comparar/);
    await expect(page.getByRole('link', { name: 'Halo Infinite' })).toBeVisible();
    await expect(page.getByRole('link', { name: 'Gears 5' })).toBeVisible();
});

test('as estatísticas mostram os totais e os géneros', async ({ page }) => {
    await entrar(page);
    await page.goto('/estatisticas');

    await expect(page.getByRole('heading', { level: 1 })).toContainText('números');
    await expect(page.getByRole('term').filter({ hasText: 'Jogos' }).locator('xpath=..')).toContainText('6');
    await expect(page.getByRole('region', { name: 'Jogos por género' })).toContainText('Tiro');
});

test('a pesquisa fica no histórico e aparece na pesquisa rápida', async ({ page }) => {
    await entrar(page);
    await page.goto('/jogos?search=Halo');
    await page.goto('/jogos');
    await expect(page.getByRole('link', { name: 'Halo', exact: true })).toBeVisible();

    await page.keyboard.press('Control+k');
    await expect(page.getByRole('dialog').getByText('Pesquisas recentes')).toBeVisible();
    await expect(page.getByRole('option', { name: 'Halo', exact: true })).toBeVisible();
});

test('termina a sessão', async ({ page }) => {
    await entrar(page);
    await page.locator('summary', { hasText: 'Menu da conta' }).click(); // abre o menu da conta no cabeçalho
    await page.getByRole('button', { name: 'Terminar sessão' }).click();

    await expect(page.getByRole('link', { name: 'Entrar' }).first()).toBeVisible();
});

test('ao abrir o link do email noutro separador, a página "Verifica o teu email" avança sozinha', async ({ context }) => {
    const espera = await context.newPage();
    await espera.goto('/login');
    await espera.getByLabel('Email').fill('e2e-novo@xboxcrm.test');
    await espera.getByLabel('Password').fill(PASSWORD);
    await espera.getByRole('button', { name: /entrar/i }).click();
    await expect(espera).toHaveURL(/\/email\/verify$/);

    // O separador aberto pelo link avisa os outros (o mesmo que separadores.js faz em "Email confirmado")
    const pedidoDashboard = espera.waitForRequest((pedido) => pedido.url().endsWith('/dashboard'));
    const novo = await context.newPage();
    await novo.goto('/');
    await novo.evaluate(() => new BroadcastChannel('gamecat-conta').postMessage({ tipo: 'email-verificado' }));

    await pedidoDashboard;
});
