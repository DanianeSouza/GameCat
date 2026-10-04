// @ts-check
/**
 * Navegação pública (sem sessão): montra, pesquisa rápida, catálogo,
 * galeria, zona de descanso e página 404.
 * Os dados vêm do E2ESeeder (6 jogos com capas geradas).
 */
import { test, expect } from '@playwright/test';

test('a página inicial mostra a montra e troca de jogo pelas miniaturas', async ({ page }) => {
    await page.goto('/');

    const montra = page.getByRole('region', { name: 'Jogos em destaque' });
    await expect(montra).toBeVisible();
    await expect(montra.getByRole('heading', { name: 'Forza Horizon 5' })).toBeVisible();

    await montra.getByRole('button', { name: 'Mostrar Halo Infinite' }).click();
    await expect(montra.getByRole('heading', { name: 'Halo Infinite' })).toBeVisible();
    await expect(montra.getByRole('button', { name: 'Mostrar Halo Infinite' })).toHaveAttribute('aria-current', 'true');
});

test('a pesquisa rápida abre com Ctrl+K e leva à ficha do jogo', async ({ page }) => {
    await page.goto('/estudios');

    await page.keyboard.press('Control+k');
    const dialogo = page.getByRole('dialog');
    await expect(dialogo).toBeVisible();

    await dialogo.getByRole('combobox').fill('sea');
    await expect(dialogo.getByRole('option')).toHaveCount(1);
    await expect(dialogo.getByRole('option').first()).toHaveAttribute('aria-selected', 'true');

    await page.keyboard.press('Enter');
    await expect(page).toHaveURL(/\/jogos\/\d+\/detalhes$/);
    await expect(page.getByRole('heading', { level: 1 })).toHaveText('Sea of Thieves');
});

test('a pesquisa rápida diz quando não encontra nada e fecha com Esc', async ({ page }) => {
    await page.goto('/');
    await page.getByRole('button', { name: /Pesquisar jogos/ }).click();

    const dialogo = page.getByRole('dialog');
    await dialogo.getByRole('combobox').fill('zzzz');
    await expect(dialogo.getByText('Nada encontrado para "zzzz".')).toBeVisible();

    await page.keyboard.press('Escape');
    await expect(dialogo).toBeHidden();
});

test('o catálogo mostra só capas e o comparar pede sessão', async ({ page }) => {
    await page.goto('/jogos');
    await expect(page.locator('[data-inclinar]')).toHaveCount(6);
    await expect(page.getByRole('table')).toHaveCount(0);
    await expect(page.getByLabel(/Comparar/)).toHaveCount(0);

    await page.goto('/jogos/comparar');
    await expect(page).toHaveURL(/\/login$/);
});

test('ordenar o catálogo pelos mais recentes', async ({ page }) => {
    await page.goto('/jogos');
    await page.getByLabel('Ordenar por').selectOption('recentes');

    await expect(page).toHaveURL(/ordem=recentes/);
    await expect(page.locator('[data-inclinar] h3').first()).toHaveText('Halo Infinite'); // 2021-12-08, o mais recente
});

test('a ficha do jogo mostra jogos semelhantes do mesmo estúdio', async ({ page }) => {
    await page.goto('/jogos');
    await page.getByRole('link', { name: /Sea of Thieves/ }).first().click();

    const semelhantes = page.getByRole('region', { name: 'Também podes gostar' });
    await expect(semelhantes.getByRole('link').first()).toContainText('Banjo-Kazooie');
});

test('a galeria tem setas e abre a imagem em ecrã inteiro', async ({ page }) => {
    await page.goto('/jogos');
    await page.getByRole('link', { name: /Sea of Thieves/ }).first().click();

    const galeria = page.locator('[data-galeria]');
    test.skip(await galeria.count() === 0, 'O jogo do seeder não tem galeria');
    await expect(galeria.getByText(/^1$/)).toBeVisible();
    await page.getByRole('button', { name: 'Imagem seguinte' }).first().click();
    await expect(page.locator('[data-galeria-numero]')).toHaveText('2');

    await page.locator('.galeria__slide.is-ativa').click();
    const ecra = page.getByRole('dialog', { name: 'Imagem ampliada' });
    await expect(ecra).toBeVisible();
    await page.keyboard.press('ArrowRight');
    await expect(ecra.locator('[data-lightbox-numero]')).toHaveText('3');
    await page.keyboard.press('Escape');
    await expect(ecra).toBeHidden();
});

test('a zona de descanso tem uma atividade para visitantes e pede conta para as outras', async ({ page }) => {
    await page.goto('/descanso');
    await expect(page.getByRole('tab', { name: 'Lago de luz' })).toHaveAttribute('aria-selected', 'true');
    await expect(page.locator('#painel-lago [data-animacao="lago"]')).toBeAttached();

    await page.getByRole('tab', { name: /Gato corredor/ }).click();
    await expect(page.getByRole('heading', { name: 'Gato corredor é para membros' })).toBeVisible();
});

test('as secções por plataforma levam aos jogos de cada uma', async ({ page }) => {
    await page.goto('/');
    await page.getByRole('navigation', { name: 'Catálogo', exact: true }).getByRole('link', { name: 'Plataformas' }).click();

    await expect(page.getByRole('heading', { name: 'Mobile' })).toBeVisible();
    await page.getByRole('main').getByRole('link', { name: /Android/ }).click();

    await expect(page.getByRole('heading', { level: 1 })).toContainText('Android');
    await expect(page.getByRole('link', { name: /Minecraft/ })).toBeVisible();
    await expect(page.getByRole('link', { name: /Halo Infinite/ })).toHaveCount(0);
});

test('a ficha mostra onde jogar e leva à editora', async ({ page }) => {
    await page.goto('/jogos');
    await page.getByRole('link', { name: /Sea of Thieves/ }).first().click();

    const ondeJogar = page.getByRole('complementary', { name: 'Onde jogar' });
    await expect(ondeJogar).toContainText('PlayStation 5');
    await expect(ondeJogar).toContainText('Steam');

    await ondeJogar.getByRole('link', { name: 'Xbox Game Studios' }).click();
    await expect(page.getByRole('heading', { level: 1 })).toHaveText('Xbox Game Studios');
    await expect(page.getByRole('link', { name: /Gears 5/ })).toBeVisible();
});

test('um endereço inexistente mostra a página 404', async ({ page }) => {
    const resposta = await page.goto('/isto-nao-existe');

    expect(resposta?.status()).toBe(404);
    await expect(page.getByRole('link', { name: /início/i }).first()).toBeVisible();
});

test.describe('com animações ligadas', () => {
    test.use({ reducedMotion: 'no-preference' });

    test.beforeEach(async ({ page }) => {
        // Salta o ecrã de carregamento (só aparece na primeira visita da sessão)
        await page.addInitScript(() => sessionStorage.setItem('gamecat.carregamento-visto', '1'));
    });

    test('a montra pode ser parada com o botão (WCAG 2.2.2)', async ({ page }) => {
        await page.goto('/');
        const montra = page.getByRole('region', { name: 'Jogos em destaque' });

        await montra.getByRole('button', { name: 'Parar a troca automática' }).click();
        await expect(montra.getByRole('button', { name: 'Retomar a troca automática' })).toHaveAttribute('aria-pressed', 'true');

        // Rato fora da montra e mais de 6 s depois: continua no primeiro jogo
        await page.mouse.move(5, 5);
        await page.waitForTimeout(7000);
        await expect(montra.getByRole('heading', { name: 'Forza Horizon 5' })).toBeVisible();
    });

    test('os cartões inclinam com o rato', async ({ page }) => {
        await page.goto('/jogos');
        const cartao = page.locator('[data-inclinar]').first();
        // Espera que o cartão acabe de entrar (sobe 18 px), senão a posição muda
        await expect(cartao).toHaveClass(/is-visivel/);
        await page.waitForTimeout(800);
        const caixa = await cartao.boundingBox();

        // Zona livre do cartão (no canto superior direito está a caixa "Comparar",
        // que fica por cima e recebe o rato); vários passos = vários pointermove
        await page.mouse.move(caixa.x + caixa.width * 0.3, caixa.y + caixa.height * 0.5);
        await page.mouse.move(caixa.x + caixa.width * 0.25, caixa.y + caixa.height * 0.4, { steps: 5 });
        await expect(cartao).toHaveClass(/is-inclinando/);
        expect(await cartao.evaluate((el) => el.style.getPropertyValue('--ry'))).not.toBe('');
    });
});
