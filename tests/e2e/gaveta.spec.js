// @ts-check
/**
 * Navegações alternativas (config/interface.php), escolhidas com
 * ?navegacao=gaveta|rail: gaveta com pesquisa e "Nesta página", pílula que
 * acompanha o scroll e barra de ícones que abre ao passar o rato.
 */
import { test, expect } from '@playwright/test';

test('a gaveta abre pelo botão de menu, pesquisa e fecha com Esc', async ({ page }) => {
    await page.goto('/jogos?navegacao=gaveta');

    await page.getByRole('button', { name: 'Abrir menu' }).click();
    const gaveta = page.getByRole('dialog', { name: 'Menu' });
    await expect(gaveta).toBeVisible();
    await expect(gaveta.getByRole('link', { name: 'Estúdios' })).toBeVisible();

    await page.keyboard.press('Escape');
    await expect(gaveta).toBeHidden();

    await page.getByRole('button', { name: 'Abrir menu' }).click();
    await gaveta.getByRole('searchbox', { name: 'Pesquisar' }).fill('halo');
    await page.keyboard.press('Enter');
    await expect(page).toHaveURL(/\/jogos\?search=halo/);
});

test('a pesquisa da gaveta pode procurar estúdios', async ({ page }) => {
    await page.goto('/jogos?navegacao=gaveta');
    await page.getByRole('button', { name: 'Abrir menu' }).click();
    const gaveta = page.getByRole('dialog', { name: 'Menu' });

    await gaveta.getByRole('button', { name: 'Estúdios' }).click();
    await expect(gaveta.getByRole('button', { name: 'Estúdios' })).toHaveAttribute('aria-pressed', 'true');
    await gaveta.getByRole('searchbox', { name: 'Pesquisar' }).fill('rare');
    await page.keyboard.press('Enter');
    await expect(page).toHaveURL(/\/estudios\?search=rare/);
});

test('"Nesta página" leva às secções da ficha', async ({ page }) => {
    await page.goto('/jogos?navegacao=gaveta');
    await page.locator('a.cartao-jogo').first().click();
    await expect(page).toHaveURL(/\/jogos\/\d+\/detalhes$/);

    await page.getByRole('button', { name: 'Abrir menu' }).click();
    const gaveta = page.getByRole('dialog', { name: 'Menu' });
    const nestaPagina = gaveta.getByRole('region', { name: 'Nesta página' });
    await nestaPagina.getByRole('link', { name: 'Sobre o jogo' }).click();

    await expect(gaveta).toBeHidden();
    await expect(page).toHaveURL(/#titulo-sobre$/);
});

test('a pílula aparece quando o cabeçalho sai do ecrã', async ({ page }) => {
    await page.setViewportSize({ width: 1280, height: 500 });
    await page.goto('/jogos?navegacao=gaveta');
    const pilula = page.locator('[data-pilula]');
    await expect(pilula).not.toHaveClass(/is-visivel/);

    await page.mouse.wheel(0, 800);
    await expect(pilula).toHaveClass(/is-visivel/);
    await pilula.getByRole('button', { name: 'Menu' }).click();
    await expect(page.getByRole('dialog', { name: 'Menu' })).toBeVisible();
});

test('a barra de ícones mostra os nomes ao passar o rato', async ({ page }) => {
    await page.setViewportSize({ width: 1280, height: 800 });
    await page.goto('/jogos?navegacao=rail');
    const barra = page.getByRole('complementary', { name: 'Navegação' });
    const rotulo = barra.getByRole('link', { name: 'Plataformas' }).locator('.rail__rotulo');

    await expect(rotulo).toHaveCSS('opacity', '0');
    await barra.getByRole('link', { name: 'Plataformas' }).hover();
    await expect(rotulo).toHaveCSS('opacity', '1');
});
