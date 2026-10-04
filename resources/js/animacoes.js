/**
 * Animações WebGL da Originkit (componentes React + three.js).
 *
 * Como usar numa vista Blade:
 *   @include('partials.animacao', ['nome' => 'globo', 'props' => [...]])
 *
 * O partial cria um <div data-animacao="globo" data-props="{...}">. Este
 * ficheiro procura esses divs e monta lá o componente React certo.
 *
 * Regras, para o site continuar rápido e acessível:
 *  - Carregamento preguiçoso: o React, o three.js e o componente só são
 *    descarregados em páginas que têm uma animação, e só quando ela fica
 *    perto do ecrã (IntersectionObserver). As outras páginas não pagam nada.
 *  - "Reduzir movimento": se o sistema operativo pedir menos animações,
 *    nada é montado e fica o fundo estático do design.
 *  - Sem WebGL (browsers antigos ou desativado), as animações three.js não
 *    montam; as cenas em canvas 2D funcionam na mesma.
 *  - Ao sair do ecrã, a animação é desmontada para libertar a placa gráfica.
 */
import { reduzirMovimento } from './utilidades.js';

// Lista de animações disponíveis. Cada entrada só é descarregada quando é
// precisa (import dinâmico = ficheiro separado no build).
const REGISTO = {
    saturno: () => import('./originkit/ui/particle-saturn-03.tsx'), // lado do ecrã de login
    globo: () => import('./originkit/ui/globe-study.tsx'), // estúdios
    'chuva-glifos': () => import('./originkit/ui/glyph-ripple.tsx'), // páginas de erro
};

// Cenas em <canvas> 2D (resources/js/cenas): não precisam de React nem de
// WebGL. Cada módulo exporta uma função montar(elemento, props) que devolve
// a função para destruir a cena.
const CENAS = {
    arcade: () => import('./cenas/arcade.js'), // catálogo de jogos
    orbitas: () => import('./cenas/orbitas.js'), // plataformas
    hiperespaco: () => import('./cenas/hiperespaco.js'), // entrar e criar conta
    grafico: () => import('./cenas/grafico.js'), // estatísticas
    corredor: () => import('./cenas/corredor.js'), // recuperar password + zona de descanso (jogo)
    lago: () => import('./cenas/lago.js'), // zona de descanso
    bolhas: () => import('./cenas/bolhas.js'), // zona de descanso
    mira: () => import('./cenas/mira.js'), // zona de descanso (ranking)
    pong: () => import('./cenas/pong.js'), // zona de descanso (2 jogadores)
    caleidoscopio: () => import('./cenas/caleidoscopio.js'), // zona de descanso
    constelacao: () => import('./cenas/constelacao.js'), // cabeçalho do dashboard
    sono: () => import('./cenas/sono.js'), // cabeçalho da zona de descanso
    desfile: () => import('./cenas/desfile.js'), // cabeçalho da página inicial
};


function temWebGL() {
    try {
        const canvas = document.createElement('canvas');
        return Boolean(canvas.getContext('webgl2') || canvas.getContext('webgl'));
    } catch {
        return false;
    }
}

/** Lê os props JSON do atributo data-props (vazio ou inválido = sem props). */
function lerProps(elemento) {
    try {
        return JSON.parse(elemento.dataset.props || '{}');
    } catch {
        return {};
    }
}

/** Monta o componente React dentro do elemento e devolve a função para desmontar. */
async function montar(elemento) {
    const cena = CENAS[elemento.dataset.animacao];
    if (cena) {
        const modulo = await cena();
        const destruir = modulo.default(elemento, lerProps(elemento));
        requestAnimationFrame(() => elemento.classList.add('is-pronta'));
        return () => {
            elemento.classList.remove('is-pronta');
            destruir();
        };
    }

    if (!temWebGL()) {
        return null; // sem WebGL fica o fundo estático do design
    }

    const carregar = REGISTO[elemento.dataset.animacao];
    if (!carregar) {
        console.warn(`Animação desconhecida: "${elemento.dataset.animacao}"`);
        return null;
    }

    const [{ createElement }, { createRoot }, modulo] = await Promise.all([
        import('react'),
        import('react-dom/client'),
        carregar(),
    ]);

    const props = lerProps(elemento);
    // Os componentes da Originkit vêm com um tamanho mínimo de "ecrã inteiro"
    // (ex.: 1200x800); aqui o tamanho é dado pelo contentor na vista.
    props.style = { minWidth: 0, minHeight: 0, ...(props.style || {}) };

    const raiz = createRoot(elemento);
    raiz.render(createElement(modulo.default, props));

    // Pequena espera para o primeiro frame aparecer antes do fade-in
    requestAnimationFrame(() => elemento.classList.add('is-pronta'));

    return () => {
        elemento.classList.remove('is-pronta');
        raiz.unmount();
    };
}

export function iniciarAnimacoes() {
    // Com "reduzir movimento" só se montam as interativas (jogos e
    // brinquedos da zona de descanso), que só mexem quando a pessoa quer
    const elementos = [...document.querySelectorAll('[data-animacao]')]
        .filter((el) => !reduzirMovimento() || el.classList.contains('animacao--interativa'));
    if (!elementos.length) {
        return;
    }

    const desmontar = new Map();

    const observador = new IntersectionObserver((entradas) => {
        entradas.forEach(async (entrada) => {
            const elemento = entrada.target;

            const estado = desmontar.get(elemento);

            if (entrada.isIntersecting && !desmontar.has(elemento)) {
                desmontar.set(elemento, 'a-montar');
                let fn = null;
                try {
                    fn = await montar(elemento);
                } catch (erro) {
                    // Um módulo que não carrega (rede, browser antigo) não
                    // pode partir o resto da página: fica o fundo estático
                    console.warn(`Animação "${elemento.dataset.animacao}" não arrancou`, erro);
                }
                // Saiu do ecrã enquanto carregava: desmonta já
                if (desmontar.get(elemento) === 'sair') {
                    fn?.();
                    desmontar.delete(elemento);
                    return;
                }
                desmontar.set(elemento, fn ?? 'sem-animacao');
            } else if (!entrada.isIntersecting && typeof estado === 'function') {
                estado();
                desmontar.delete(elemento);
            } else if (!entrada.isIntersecting && estado === 'a-montar') {
                desmontar.set(elemento, 'sair');
            }
        });
    }, { rootMargin: '200px' });

    elementos.forEach((elemento) => observador.observe(elemento));
}
