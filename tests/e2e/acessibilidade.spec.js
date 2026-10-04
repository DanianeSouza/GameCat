// @ts-check
/**
 * Auditoria automática de acessibilidade com o axe-core (o motor usado
 * pelo Lighthouse): cada página é verificada contra as regras WCAG 2.1
 * A/AA. O teste falha se houver problemas "serious" ou "critical"
 * (contraste insuficiente, botões sem nome, imagens sem alt, etc.).
 *
 * Nota: o axe apanha cerca de metade dos problemas possíveis; o resto
 * (ordem de leitura, sentido dos textos) precisa de revisão humana.
 */
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';

const PAGINAS_PUBLICAS = [
    ['Início', '/'],
    ['Estúdios', '/estudios'],
    ['Catálogo', '/jogos'],
    ['Zona de descanso', '/descanso'],
    ['Recuperar password', '/forgot-password'],
    ['Plataformas', '/plataformas'],
    ['Secção Android', '/plataformas/android'],
    ['Editoras', '/editoras'],
    ['Login', '/login'],
    ['Registo', '/register'],
    ['Termos de Utilização', '/termos'],
    ['Política de Privacidade', '/privacidade'],
    ['Página 404', '/isto-nao-existe'],
];

/** @param {import('@playwright/test').Page} page */
async function verificar(page) {
    // Espera que a página esteja pronta (JS inicializado e fontes carregadas):
    // o axe mede as cores reais, e a meio do arranque podem não ser as finais
    await page.waitForLoadState('load');
    await page.waitForFunction(() => window.__movimentoPronto === true || !document.querySelector('script[type="module"]'), null, { timeout: 5000 }).catch(() => {});
    await page.evaluate(() => document.fonts.ready);
    // E que as animações de entrada (fade-in) acabem: a meio, o texto ainda
    // está meio transparente e o axe mede um contraste mais baixo que o real
    // (no máximo 3 s: uma animação em pausa nunca "acaba")
    await page.evaluate(() => Promise.race([
        Promise.all(document.getAnimations()
            .filter((a) => a.playState === 'running' && a.effect?.getTiming().iterations !== Infinity)
            .map((a) => a.finished.catch(() => {}))),
        new Promise((resolve) => setTimeout(resolve, 3000)),
    ]));
    // Mais uma volta de pintura, para o axe ler as cores já assentes
    await page.waitForTimeout(150);

    const resultado = await new AxeBuilder({ page })
        .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'])
        // As animações WebGL são decorativas (aria-hidden) e não têm texto
        .exclude('[data-animacao]')
        .analyze();

    const graves = resultado.violations.filter((v) => ['serious', 'critical'].includes(v.impact ?? ''));
    // Mensagem legível quando falha: regra, impacto e onde está
    const resumo = graves.map((v) => `${v.impact} · ${v.id}: ${v.help}\n    ${v.nodes.slice(0, 3).map((n) => n.target.join(' ')).join('\n    ')}`);
    expect(resumo, 'Problemas de acessibilidade').toEqual([]);
}

for (const [nome, caminho] of PAGINAS_PUBLICAS) {
    test(`${nome} não tem problemas graves de acessibilidade`, async ({ page }) => {
        await page.goto(caminho);
        await verificar(page);
    });
}

test('Ficha do jogo não tem problemas graves de acessibilidade', async ({ page }) => {
    await page.goto('/jogos');
    await page.getByRole('link', { name: /Halo Infinite/ }).first().click();
    await verificar(page);
});

test('Pesquisa rápida aberta não tem problemas graves de acessibilidade', async ({ page }) => {
    await page.goto('/');
    await page.keyboard.press('Control+k');
    await page.getByRole('combobox').fill('ha');
    await expect(page.getByRole('option').first()).toBeVisible();
    // Espera que a caixa acabe de aparecer (opacidade total) antes de medir o contraste
    await expect(page.getByRole('dialog')).toHaveCSS('opacity', '1');
    await verificar(page);
});

test('Dashboard (com sessão) não tem problemas graves de acessibilidade', async ({ page }) => {
    await page.goto('/login');
    await page.getByLabel('Email').fill('e2e@xboxcrm.test');
    await page.getByLabel('Password').fill('XboxE2e2026');
    await page.getByRole('button', { name: /entrar/i }).click();
    await expect(page).toHaveURL(/\/dashboard$/);
    await verificar(page);

    // Páginas só para membros
    for (const caminho of ['/estatisticas', '/jogos', '/descanso']) {
        await page.goto(caminho);
        await verificar(page);
    }
});

test('dá para navegar só com o teclado: o primeiro Tab mostra "Saltar para o conteúdo"', async ({ page }) => {
    await page.goto('/');
    await page.keyboard.press('Tab');
    const saltar = page.getByRole('link', { name: 'Saltar para o conteúdo' });
    await expect(saltar).toBeFocused();
    await expect(saltar).toBeVisible();
});
