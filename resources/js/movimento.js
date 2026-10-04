/**
 * Movimento da interface (sem bibliotecas):
 *
 *  - [data-revelar]: o elemento sobe e aparece quando entra no ecrã.
 *    Num grupo, cada item pode ter style="--i: N" para entrar em cascata.
 *  - img.img-suave: a imagem aparece com fade quando acaba de carregar.
 *  - [data-montra]: carrossel de destaque da página inicial (troca a cada
 *    6 s, pausa com o rato/foco, miniaturas clicáveis, setas do teclado).
 *  - [data-inclinar]: cartão inclina em 3D a seguir o rato.
 *  - [data-jogo-id]: a capa "voa" para a ficha do jogo ao navegar.
 *
 * Com "reduzir movimento", tudo aparece de imediato e a montra não avança
 * sozinha (só pelas miniaturas). O CSS correspondente está em app.css.
 */
import { reduzirMovimento } from './utilidades.js';

function iniciarRevelar() {
    const elementos = document.querySelectorAll('[data-revelar]');
    if (!elementos.length || !('IntersectionObserver' in window)) return;

    const observador = new IntersectionObserver((entradas) => {
        entradas.forEach((entrada) => {
            if (entrada.isIntersecting) {
                entrada.target.classList.add('is-visivel');
                observador.unobserve(entrada.target);
            }
        });
    }, { rootMargin: '0px 0px -8% 0px' });

    // Navegação dentro do site: o que já está à vista aparece logo (sem
    // cascata a cada clique); só o que está mais abaixo entra ao fazer scroll
    const interna = document.documentElement.classList.contains('navegacao-interna');
    elementos.forEach((elemento) => {
        if (interna) {
            if (elemento.getBoundingClientRect().top < window.innerHeight) {
                elemento.classList.add('is-visivel');
                return;
            }
            elemento.classList.add('revelar-depois');
        }
        observador.observe(elemento);
    });
}

function iniciarImagensSuaves() {
    document.querySelectorAll('img.img-suave').forEach((imagem) => {
        const mostrar = () => imagem.classList.add('is-carregada');
        if (imagem.complete) {
            mostrar();
        } else {
            imagem.addEventListener('load', mostrar, { once: true });
            // Imagem em falta: esconde-a (fica o fundo do cartão) em vez do ícone de imagem partida
            imagem.addEventListener('error', () => imagem.classList.add('is-erro'), { once: true });
        }
    });
}

function iniciarMontra(montra) {
    const slides = [...montra.querySelectorAll('.montra__slide')];
    const miniaturas = [...montra.querySelectorAll('.montra__miniatura')];
    const tempo = parseInt(montra.dataset.tempo || '6000', 10);
    if (slides.length < 2) return;

    let atual = 0;
    let temporizador = null;
    montra.style.setProperty('--montra-tempo', `${tempo}ms`);

    const ir = (indice) => {
        atual = (indice + slides.length) % slides.length;
        slides.forEach((slide, i) => {
            const ativa = i === atual;
            slide.classList.toggle('is-ativa', ativa);
            slide.toggleAttribute('inert', !ativa);
            slide.setAttribute('aria-hidden', ativa ? 'false' : 'true');
        });
        miniaturas.forEach((mini, i) => mini.setAttribute('aria-current', i === atual ? 'true' : 'false'));
        agendar();
    };

    const agendar = () => {
        clearTimeout(temporizador);
        if (!reduzirMovimento() && !montra.hasAttribute('data-pausada') && !montra.hasAttribute('data-parada')) {
            temporizador = setTimeout(() => ir(atual + 1), tempo);
        }
    };

    // data-pausada: pausa momentânea (rato/foco em cima); data-parada: o utilizador carregou em "parar"
    const pausar = () => { montra.setAttribute('data-pausada', ''); clearTimeout(temporizador); };
    const retomar = () => {
        if (montra.hasAttribute('data-parada')) return;
        montra.removeAttribute('data-pausada');
        ir(atual);
    };

    const botaoPausa = montra.querySelector('[data-montra-pausa]');
    if (reduzirMovimento()) botaoPausa?.setAttribute('hidden', ''); // já não avança sozinha
    botaoPausa?.addEventListener('click', () => {
        const parar = !montra.hasAttribute('data-parada');
        montra.toggleAttribute('data-parada', parar);
        botaoPausa.setAttribute('aria-pressed', String(parar));
        const rotulo = parar ? 'Retomar a troca automática dos destaques' : 'Parar a troca automática dos destaques';
        botaoPausa.setAttribute('aria-label', rotulo);
        botaoPausa.title = rotulo;
        const texto = botaoPausa.querySelector('[data-montra-rotulo]');
        if (texto) texto.textContent = parar ? 'Continuar' : 'Parar';
        botaoPausa.querySelector('[data-icone-pausa]')?.toggleAttribute('hidden', parar);
        botaoPausa.querySelector('[data-icone-continuar]')?.toggleAttribute('hidden', !parar);
        if (parar) pausar();
    });

    miniaturas.forEach((mini, i) => mini.addEventListener('click', () => ir(i)));
    montra.addEventListener('mouseenter', pausar);
    montra.addEventListener('mouseleave', retomar);
    montra.addEventListener('focusin', pausar);
    montra.addEventListener('focusout', (e) => { if (!montra.contains(e.relatedTarget)) retomar(); });
    montra.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowRight') ir(atual + 1);
        if (e.key === 'ArrowLeft') ir(atual - 1);
    });

    // Separador escondido: não vale a pena trocar imagens que ninguém vê
    document.addEventListener('visibilitychange', () => (document.hidden ? clearTimeout(temporizador) : agendar()));

    ir(0);
}

/**
 * Inclinação 3D dos cartões [data-inclinar] a seguir o rato, com um
 * brilho na posição do cursor. Só em dispositivos com rato (num ecrã
 * tátil não há "hover") e sem "reduzir movimento".
 */
function iniciarInclinacao() {
    if (reduzirMovimento() || !window.matchMedia('(hover: hover) and (pointer: fine)').matches) return;

    const INCLINACAO_MAXIMA = 7; // graus

    document.querySelectorAll('[data-inclinar]').forEach((cartao) => {
        cartao.addEventListener('pointermove', (evento) => {
            const caixa = cartao.getBoundingClientRect();
            const x = (evento.clientX - caixa.left) / caixa.width; // 0 (esquerda) a 1 (direita)
            const y = (evento.clientY - caixa.top) / caixa.height;
            cartao.classList.add('is-inclinando');
            cartao.style.setProperty('--ry', `${((x - 0.5) * 2 * INCLINACAO_MAXIMA).toFixed(2)}deg`);
            cartao.style.setProperty('--rx', `${((0.5 - y) * 2 * INCLINACAO_MAXIMA).toFixed(2)}deg`);
            cartao.style.setProperty('--mx', `${(x * 100).toFixed(1)}%`);
            cartao.style.setProperty('--my', `${(y * 100).toFixed(1)}%`);
        });
        cartao.addEventListener('pointerleave', () => {
            cartao.classList.remove('is-inclinando');
            ['--rx', '--ry', '--mx', '--my'].forEach((nome) => cartao.style.removeProperty(nome));
        });
    });
}

/**
 * Transição da capa entre páginas (View Transitions API, ver app.css):
 *  - ao clicar num jogo, a imagem dele recebe .vt-capa e o browser anima-a
 *    até ao cabeçalho da ficha (que também tem .vt-capa);
 *  - ao voltar da ficha, a capa regressa ao cartão do mesmo jogo.
 * Os elementos com a imagem de cada jogo têm data-jogo-id="N".
 */
const ROTA_FICHA = /\/jogos\/(\d+)\/detalhes\/?$/;

function marcarCapa(imagem) {
    // O nome da transição tem de ser único na página: tira-o dos outros
    document.querySelectorAll('.vt-capa').forEach((outra) => outra !== imagem && outra.classList.remove('vt-capa'));
    imagem?.classList.add('vt-capa');
}

function capaDoJogo(id) {
    return document.querySelector(`[data-jogo-id="${id}"] img`);
}

function iniciarTransicaoCapas() {
    document.addEventListener('click', (evento) => {
        const ligacao = evento.target.closest('a[href]');
        if (!ligacao || evento.defaultPrevented || evento.button !== 0 || evento.metaKey || evento.ctrlKey || evento.shiftKey) return;

        const rota = new URL(ligacao.href, location.href);
        const id = rota.origin === location.origin && rota.pathname.match(ROTA_FICHA)?.[1];
        if (!id) return;

        // Primeiro a imagem dentro do próprio elemento clicado; senão a do bloco do jogo
        const bloco = ligacao.closest(`[data-jogo-id="${id}"]`);
        marcarCapa(bloco?.querySelector('img') ?? capaDoJogo(id));
    });
}

// Ao "voltar" da ficha, a capa regressa ao cartão do mesmo jogo. Registado
// logo ao carregar o módulo (e não no DOMContentLoaded), porque o evento
// "pagereveal" acontece antes do primeiro desenho da página
window.addEventListener('pagereveal', (evento) => {
    if (!evento.viewTransition || !window.navigation?.activation?.from) return;
    const anterior = new URL(window.navigation.activation.from.url).pathname.match(ROTA_FICHA)?.[1];
    if (anterior && !ROTA_FICHA.test(location.pathname)) {
        const imagem = capaDoJogo(anterior);
        if (imagem) {
            marcarCapa(imagem);
            evento.viewTransition.finished.finally(() => imagem.classList.remove('vt-capa'));
        }
    }
});

export function iniciarMovimento() {
    // O <head> já pôs a classe (para não haver "piscar"); isto confirma que
    // o JS correu, senão o script do <head> volta a mostrar tudo (ver layouts)
    window.__movimentoPronto = true;
    document.documentElement.classList.add('movimento-ativo');
    iniciarRevelar();
    iniciarImagensSuaves();
    document.querySelectorAll('[data-montra]').forEach(iniciarMontra);
    iniciarInclinacao();
    iniciarTransicaoCapas();
}
