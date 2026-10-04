/**
 * Listas contínuas (catálogo, estúdios, editoras, plataformas): a grelha
 * [data-lista-continua] cresce com a página seguinte em vez de mudar de
 * página. Ver views/vendor/pagination/continuo.blade.php.
 *
 * - "Mostrar mais" vai buscar a página seguinte (o mesmo endereço com
 *   ?page=N), tira-lhe os cartões e acrescenta-os à grelha.
 * - Ao chegar perto do fim carrega sozinho, no máximo AUTOMATICAS vezes;
 *   depois só com clique, para o rodapé continuar alcançável.
 * - Ao voltar atrás (de uma ficha), volta a carregar as mesmas páginas e
 *   repõe o scroll, para a pessoa não perder o sítio.
 * - Depois de acrescentar, emite "gamecat:conteudo" (ícones, imagens...).
 * Se algo falhar, segue o link normal (página N), como sem JavaScript.
 */
const AUTOMATICAS = 2;
const CHAVE = 'gamecat:lista:';

function chaveDaPagina() {
    return CHAVE + location.pathname + location.search;
}

async function buscarPagina(url) {
    const resposta = await fetch(url, { headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
    if (!resposta.ok) throw new Error(String(resposta.status));
    return new DOMParser().parseFromString(await resposta.text(), 'text/html');
}

function iniciarLista(lista) {
    const controlo = document.querySelector('[data-lista-continua-controlo]');
    if (!controlo) return;

    const estado = controlo.querySelector('[data-lista-continua-estado]');
    const barra = controlo.querySelector('[data-lista-continua-barra]');
    controlo.querySelector('[data-lista-continua-paginas]')?.setAttribute('hidden', '');

    let botao = controlo.querySelector('[data-lista-continua-mais]');
    let paginasCarregadas = 1;
    let automaticas = 0;
    let aCarregar = false;
    let observador = null;

    const atualizarEstado = (ate, total, proxima) => {
        estado.replaceChildren('A mostrar ', Object.assign(document.createElement('strong'), { className: 'font-pixel text-foreground', textContent: ate }),
            ' de ', Object.assign(document.createElement('strong'), { className: 'font-pixel text-foreground', textContent: total }));
        if (barra) barra.style.width = `${Math.round((ate / total) * 100)}%`;

        if (!proxima) {
            observador?.disconnect();
            const fim = document.createElement('p');
            fim.className = 'text-sm text-muted-foreground';
            fim.textContent = 'Chegaste ao fim da lista.';
            botao?.replaceWith(fim);
            botao = null;
            return;
        }
        botao.href = proxima;
        const rotulo = botao.querySelector('[data-lista-continua-rotulo]');
        if (rotulo) rotulo.textContent = `Mostrar mais ${Math.min(Number(controlo.dataset.porPagina) || 24, total - ate)}`;
    };

    /** Vai buscar a página seguinte e acrescenta os cartões. Devolve o 1.º cartão novo. */
    const carregarMais = async () => {
        if (aCarregar || !botao) return null;
        aCarregar = true;
        const url = botao.href;
        botao.setAttribute('aria-busy', 'true');
        botao.classList.add('is-a-carregar');
        const rotulo = botao.querySelector('[data-lista-continua-rotulo]');
        const textoAntes = rotulo?.textContent;
        if (rotulo) rotulo.textContent = 'A carregar…';

        try {
            const documento = await buscarPagina(url);
            const novaLista = documento.querySelector(`[data-lista-continua="${lista.dataset.listaContinua}"]`);
            const novoControlo = documento.querySelector('[data-lista-continua-controlo]');
            if (!novaLista || !novoControlo) throw new Error('lista em falta');

            const novos = [...novaLista.children];
            lista.append(...novos);
            paginasCarregadas++;
            guardarEstado();

            botao.removeAttribute('aria-busy');
            botao.classList.remove('is-a-carregar');
            atualizarEstado(Number(novoControlo.dataset.ate), Number(novoControlo.dataset.total), novoControlo.dataset.proxima || '');
            document.dispatchEvent(new CustomEvent('gamecat:conteudo', { detail: { elementos: novos } }));
            return novos[0] ?? null;
        } catch {
            location.href = url; // sem rede ou resposta estranha: navegação normal
            return null;
        } finally {
            aCarregar = false;
            if (botao && rotulo && rotulo.textContent === 'A carregar…') rotulo.textContent = textoAntes;
        }
    };

    const guardarEstado = () => {
        try {
            sessionStorage.setItem(chaveDaPagina(), JSON.stringify({ paginas: paginasCarregadas, y: window.scrollY }));
        } catch {
            // sem sessionStorage: ao voltar atrás começa do início
        }
    };

    if (!botao) return;

    // Clique: carrega e passa o foco para o primeiro cartão novo (teclado e leitores de ecrã)
    botao.addEventListener('click', async (evento) => {
        if (evento.metaKey || evento.ctrlKey || evento.shiftKey || evento.button !== 0) return;
        evento.preventDefault();
        const primeiro = await carregarMais();
        const alvo = primeiro?.matches('a, button') ? primeiro : primeiro?.querySelector('a[href], button');
        alvo?.focus({ preventScroll: false });
    });

    // Perto do fim: carrega sozinho (até AUTOMATICAS vezes)
    if ('IntersectionObserver' in window) {
        observador = new IntersectionObserver(async ([entrada]) => {
            if (!entrada.isIntersecting || aCarregar) return;
            automaticas++;
            if (automaticas >= AUTOMATICAS) observador.disconnect();
            await carregarMais();
        }, { rootMargin: '0px 0px 500px 0px' });
        observador.observe(controlo);
    }

    // Guarda o scroll ao sair (para "voltar atrás" repor o sítio)
    window.addEventListener('pagehide', guardarEstado);

    // Voltar atrás: carrega as mesmas páginas que estavam abertas e repõe o scroll
    let navegacao = 'navigate';
    try {
        navegacao = performance.getEntriesByType('navigation')[0]?.type ?? 'navigate';
    } catch {
        // browser antigo
    }
    let guardado = null;
    try {
        guardado = JSON.parse(sessionStorage.getItem(chaveDaPagina()) || 'null');
    } catch {
        guardado = null;
    }
    if (navegacao === 'back_forward' && guardado?.paginas > 1) {
        (async () => {
            observador?.disconnect();
            while (paginasCarregadas < guardado.paginas && botao) {
                if (!(await carregarMais())) break;
            }
            window.scrollTo(0, guardado.y || 0);
        })();
    } else {
        try {
            sessionStorage.removeItem(chaveDaPagina());
        } catch {
            // nada a limpar
        }
    }
}

export function iniciarListasContinuas() {
    document.querySelectorAll('[data-lista-continua]').forEach(iniciarLista);
}
