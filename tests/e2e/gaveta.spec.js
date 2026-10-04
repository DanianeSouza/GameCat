// @ts-check
/**
 * Navegação: gaveta com pesquisa e "Nesta página", pílula que acompanha o
 * scroll e opção de fixar a gaveta ao lado.
 */
import { test, expect } from '@playwright/test';

test('a gaveta abre pelo botão de menu, pesquisa e fecha com Esc', async ({ page }) => {
    await page.goto('/jogos');

    await page.getByRole('button', { name: 'Abrir menu' }).click();
    const gaveta = page.getByRole('dialog', { name: 'Menu' });
    await expect(gaveta).toBeVisible();
    await expect(gaveta.getByRole('link', { name: 'Estúdios' })).toBeVisible();

    await page.keyboard.press('Escape');
    await expect(gaveta).toBeHidden();

    await page.getByRole('button', { name: 'Abrir menu' }).click();
    await gaveta.getByRole('combobox', { name: 'Pesquisar' }).fill('halo');
    await page.keyboard.press('Enter');
    await expect(page).toHaveURL(/\/jogos\?search=halo/);
});

test('a pesquisa da gaveta pode procurar estúdios', async ({ page }) => {
    await page.goto('/jogos');
    await page.getByRole('button', { name: 'Abrir menu' }).click();
    const gaveta = page.getByRole('dialog', { name: 'Menu' });

    await gaveta.getByRole('button', { name: 'Estúdios' }).click();
    await expect(gaveta.getByRole('button', { name: 'Estúdios' })).toHaveAttribute('aria-pressed', 'true');
    await gaveta.getByRole('combobox', { name: 'Pesquisar' }).fill('rare');
    await page.keyboard.press('Enter');
    await expect(page).toHaveURL(/\/estudios\?search=rare/);
});

test('"Nesta página" leva às secções da ficha', async ({ page }) => {
    await page.goto('/jogos');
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
    await page.goto('/jogos');
    const pilula = page.locator('[data-pilula]');
    await expect(pilula).not.toHaveClass(/is-visivel/);

    await page.mouse.wheel(0, 800);
    await expect(pilula).toHaveClass(/is-visivel/);
    await pilula.getByRole('button', { name: 'Menu' }).click();
    await expect(page.getByRole('dialog', { name: 'Menu' })).toBeVisible();
});

test('a gaveta pode ficar fixa ao lado e lembra-se disso', async ({ page }) => {
    await page.setViewportSize({ width: 1280, height: 800 });
    await page.goto('/jogos');
    await page.getByRole('button', { name: 'Abrir menu' }).click();
    await page.getByRole('button', { name: 'Fixar menu ao lado' }).click();

    // Fixa: deixa de ser modal, a página continua utilizável
    await page.goto('/estudios');
    const gaveta = page.locator('#gaveta');
    await expect(gaveta).toBeVisible();
    await expect(page.getByRole('button', { name: 'Fixar menu ao lado' })).toHaveAttribute('aria-pressed', 'true');

    // Fechar = deixar de fixar
    await gaveta.getByRole('button', { name: 'Fechar menu' }).click();
    await expect(gaveta).toBeHidden();
    await page.reload();
    await expect(gaveta).toBeHidden();
});

test('a pesquisa do catálogo sugere jogos a partir de 2 letras', async ({ page }) => {
    await page.goto('/jogos');
    const campo = page.getByRole('combobox', { name: 'Pesquisar jogo' });
    await campo.fill('ha');

    const sugestoes = page.getByRole('listbox', { name: 'Sugestões' });
    await expect(sugestoes.getByRole('option', { name: /Halo Infinite/ })).toBeVisible();
    await expect(campo).toHaveAttribute('aria-expanded', 'true');

    await page.keyboard.press('ArrowDown');
    await page.keyboard.press('Enter');
    await expect(page).toHaveURL(/\/jogos\/\d+\/detalhes$/);
    await expect(page.getByRole('heading', { level: 1 })).toHaveText('Halo Infinite');
});
