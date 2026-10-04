/**
 * Base comum das cenas em <canvas> 2D (arcade, órbitas, hiperespaço, gráfico).
 *
 * Trata do que todas precisam e que é fácil esquecer:
 *  - canvas nítido em ecrãs de alta densidade (devicePixelRatio, limitado a 2);
 *  - redimensionar quando o contentor muda (ResizeObserver);
 *  - um único ciclo requestAnimationFrame com "dt" em segundos, limitado
 *    para não dar saltos quando o separador volta a ficar visível;
 *  - pausa automática com o separador escondido;
 *  - destruir() que limpa tudo (o animacoes.js chama-o ao sair do ecrã).
 *
 * Uso:
 *   export default function montar(elemento, props) {
 *       return criarCena(elemento, {
 *           iniciar(cena) { ... },            // opcional, corre a cada resize
 *           desenhar(ctx, cena, dt, t) { ... }
 *       });
 *   }
 * "cena" tem { largura, altura, canvas } em píxeis CSS.
 */
// Os textos dos jogos usam a letra de píxeis: pede-a já, para o primeiro
// frame não sair com a letra de recurso (o canvas não a carrega sozinho)
document.fonts?.load('600 16px "Pixelify Sans Variable"').catch(() => {});

export function criarCena(elemento, { iniciar, desenhar }) {
    const canvas = document.createElement('canvas');
    canvas.style.cssText = 'position:absolute;inset:0;width:100%;height:100%;display:block';
    elemento.appendChild(canvas);

    const ctx = canvas.getContext('2d');
    const cena = { canvas, largura: 0, altura: 0 };

    function medir() {
        const caixa = elemento.getBoundingClientRect();
        const dpr = Math.min(window.devicePixelRatio || 1, 2);
        cena.largura = Math.max(1, Math.round(caixa.width));
        cena.altura = Math.max(1, Math.round(caixa.height));
        canvas.width = Math.round(cena.largura * dpr);
        canvas.height = Math.round(cena.altura * dpr);
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        iniciar?.(cena);
    }

    const observador = new ResizeObserver(medir);
    observador.observe(elemento);
    medir();

    let pedido = 0;
    let anterior = performance.now();
    let tempo = 0;

    function ciclo(agora) {
        // Nunca negativo: o 1.º frame pode chegar com um tempo anterior ao do arranque
        const dt = Math.max(0, Math.min((agora - anterior) / 1000, 1 / 20));
        anterior = agora;
        tempo += dt;
        desenhar(ctx, cena, dt, tempo);
        pedido = requestAnimationFrame(ciclo);
    }

    function aoMudarVisibilidade() {
        cancelAnimationFrame(pedido);
        if (!document.hidden) {
            anterior = performance.now();
            pedido = requestAnimationFrame(ciclo);
        }
    }

    document.addEventListener('visibilitychange', aoMudarVisibilidade);
    pedido = requestAnimationFrame(ciclo);

    return function destruir() {
        cancelAnimationFrame(pedido);
        observador.disconnect();
        document.removeEventListener('visibilitychange', aoMudarVisibilidade);
        canvas.remove();
    };
}

/** Número aleatório entre a e b. */
export const aleatorio = (a, b) => a + Math.random() * (b - a);

/** Converte #rrggbb + opacidade em rgba(). */
export function rgba(hex, alfa) {
    const n = parseInt(hex.slice(1), 16);
    return `rgba(${(n >> 16) & 255},${(n >> 8) & 255},${n & 255},${alfa})`;
}

/**
 * Jogos e brinquedos interativos: o contentor recebe foco (para o teclado),
 * um papel e uma descrição para os leitores de ecrã.
 */
export function tornarInterativo(elemento, descricao) {
    elemento.tabIndex = 0;
    elemento.setAttribute('role', 'application');
    elemento.setAttribute('aria-label', descricao);
}

/**
 * Os jogos ouvem o teclado na janela toda (para o Espaço funcionar logo
 * depois de escolher o separador), mas só quando faz sentido:
 *  - o jogo está visível no ecrã;
 *  - a pessoa não está a escrever (input, textarea…);
 *  - o foco não está noutro botão ou link: aí o Espaço/Enter continua a
 *    carregar nesse botão e as setas continuam a fazer scroll. Exceções:
 *    o próprio jogo, os separadores e o botão de som.
 */
export function teclaParaJogo(evento, elemento) {
    if (elemento.offsetParent === null) return false;
    const caixa = elemento.getBoundingClientRect();
    if (caixa.bottom < 0 || caixa.top > window.innerHeight) return false;

    const alvo = evento.target;
    if (!alvo?.closest || alvo === document.body || elemento.contains(alvo)) return true;
    if (alvo.closest('input, textarea, select, [contenteditable="true"]')) return false;
    if (alvo.closest('[role="tab"], [data-som]')) return true;
    return !alvo.closest('a, button, summary, [role="button"], [role="menuitem"]');
}
