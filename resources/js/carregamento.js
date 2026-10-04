/**
 * Ecrã de carregamento com o Gyro Loader (Originkit).
 *
 * Quando aparece:
 *  1. Na primeira página aberta em cada sessão do browser, até a página
 *     acabar de carregar (fica pelo menos 0,6 s para não "piscar").
 *  2. Ao mudar de página (link ou formulário), mas só se a página seguinte
 *     demorar mais de 1,2 segundos. Navegações rápidas não mostram nada.
 *
 * Não aparece com "reduzir movimento" nem sem WebGL. Links para outros
 * sites, novos separadores, downloads e âncoras (#) também são ignorados.
 * Para desligar num link/formulário específico: data-sem-carregamento.
 */
import { reduzirMovimento } from './utilidades.js';

const ATRASO_NAVEGACAO_MS = 1200; // só para páginas mesmo lentas (antes 500 ms aparecia a cada clique no "php artisan serve")
const TEMPO_MINIMO_MS = 600;
const CHAVE_SESSAO = 'gamecat.carregamento-visto';

const carregarLoader = () => import('./originkit/ui/gyro-loader.tsx');

let raiz = null;
let mostradoEm = 0;

function sessao(acao, valor) {
    // sessionStorage pode estar bloqueado (modo privado): nunca rebenta
    try {
        return acao === 'ler' ? sessionStorage.getItem(CHAVE_SESSAO) : sessionStorage.setItem(CHAVE_SESSAO, valor);
    } catch {
        return null;
    }
}

async function mostrar(ecra) {
    ecra.hidden = false;
    requestAnimationFrame(() => ecra.classList.add('is-visivel'));
    mostradoEm = performance.now();

    if (raiz) return;

    const [{ createElement }, { createRoot }, modulo] = await Promise.all([
        import('react'),
        import('react-dom/client'),
        carregarLoader(),
    ]);

    raiz = createRoot(ecra.querySelector('[data-loader]'));
    raiz.render(createElement(modulo.default, {
        background: 'transparent',
        baseColor: '#4D8DFF',
        accentColor: '#FF3EC9',
        speed: 55,
        distance: 8,
        // O componente vem preparado para ocupar um ecrã inteiro; aqui é uma caixa pequena
        style: { minWidth: 0, minHeight: 0 },
    }));
}

function esconder(ecra) {
    const espera = Math.max(0, TEMPO_MINIMO_MS - (performance.now() - mostradoEm));

    setTimeout(() => {
        ecra.classList.remove('is-visivel');
        setTimeout(() => {
            ecra.hidden = true;
            raiz?.unmount();
            raiz = null;
        }, 300);
    }, espera);
}

/** O clique vai abrir outra página deste site no mesmo separador? */
function eNavegacaoInterna(evento, link) {
    if (evento.defaultPrevented || evento.button !== 0 || evento.metaKey || evento.ctrlKey || evento.shiftKey || evento.altKey) return false;
    if (link.target && link.target !== '_self') return false;
    if (link.hasAttribute('download') || link.hasAttribute('data-sem-carregamento')) return false;

    const url = new URL(link.href, location.href);
    if (url.origin !== location.origin) return false;

    // Âncora na mesma página (#reviews): não há navegação
    return !(url.pathname === location.pathname && url.search === location.search && url.hash);
}

export function iniciarCarregamento() {
    const ecra = document.getElementById('carregamento');
    if (!ecra || reduzirMovimento()) return;

    // 1. Primeira visita da sessão
    if (!sessao('ler') && document.readyState !== 'complete') {
        sessao('gravar', '1');
        mostrar(ecra);
        window.addEventListener('load', () => esconder(ecra), { once: true });
    }

    // 2. Mudança de página lenta
    let temporizador = null;
    const agendar = () => {
        clearTimeout(temporizador);
        temporizador = setTimeout(() => mostrar(ecra), ATRASO_NAVEGACAO_MS);
    };

    document.addEventListener('click', (evento) => {
        const link = evento.target.closest('a[href]');
        if (link && eNavegacaoInterna(evento, link)) agendar();
    });

    document.addEventListener('submit', (evento) => {
        // Só formulários que mudam de página (os de confirmação podem ser cancelados)
        if (!evento.defaultPrevented && !evento.target.hasAttribute('data-sem-carregamento')) agendar();
    });

    // Voltar atrás com o botão do browser (página vinda da cache): esconde logo
    window.addEventListener('pageshow', (evento) => {
        if (evento.persisted) {
            clearTimeout(temporizador);
            ecra.hidden = true;
            ecra.classList.remove('is-visivel');
        }
    });

    // Descarrega o loader em segundo plano, para estar pronto quando for preciso
    (window.requestIdleCallback || setTimeout)(() => carregarLoader());
}
