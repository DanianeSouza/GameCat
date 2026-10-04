/**
 * Navegações "gaveta" e "rail" (ver config/interface.php e layouts/dashboard).
 *
 * - Gaveta: <dialog id="gaveta"> aberto com showModal() (o browser trata do
 *   foco, do Esc e do fundo escuro). Botões [data-gaveta-abrir] abrem-na.
 * - Pílula: aparece quando o cabeçalho sai do ecrã (IntersectionObserver).
 * - "Nesta página": atalhos montados a partir dos títulos com id da página
 *   (h2 das secções) e dos separadores (ex.: jogos da zona de descanso).
 * - Pesquisa da gaveta: escolher onde pesquisar (jogos, estúdios, editoras).
 * - "Vistos recentemente": as fichas abertas ficam guardadas no browser
 *   (localStorage), só neste dispositivo.
 * - Fixar: no computador, a gaveta pode ficar aberta como barra lateral.
 */
const CHAVE_FIXA = 'gamecat:gaveta-fixa';
const CHAVE_VISTOS = 'gamecat:vistos';
const MAX_VISTOS = 6;
const computador = window.matchMedia('(min-width: 64rem)');

function ler(chave, omissao) {
    try {
        const valor = localStorage.getItem(chave);
        return valor === null ? omissao : JSON.parse(valor);
    } catch {
        return omissao;
    }
}

function guardar(chave, valor) {
    try {
        localStorage.setItem(chave, JSON.stringify(valor));
    } catch {
        // modo privado ou armazenamento cheio: a funcionalidade fica só por esta visita
    }
}

/** Ficha de um jogo aberta: guarda-a nos "vistos recentemente". */
function registarVisto() {
    const elemento = document.querySelector('[data-visto]');
    if (!elemento) return;
    try {
        const jogo = JSON.parse(elemento.dataset.visto);
        const vistos = ler(CHAVE_VISTOS, []).filter((v) => v && v.id !== jogo.id);
        guardar(CHAVE_VISTOS, [jogo, ...vistos].slice(0, MAX_VISTOS));
    } catch {
        // dados inválidos: ignora
    }
}

function desenharVistos(gaveta) {
    const seccao = gaveta.querySelector('[data-vistos]');
    const lista = gaveta.querySelector('[data-vistos-lista]');
    if (!seccao || !lista) return;

    const atual = document.querySelector('[data-visto]');
    const idAtual = atual ? JSON.parse(atual.dataset.visto).id : null;
    const vistos = ler(CHAVE_VISTOS, []).filter((v) => v && v.id !== idAtual && typeof v.url === 'string' && v.url.startsWith('/')).slice(0, MAX_VISTOS);

    // Construído com textContent / atributos (nunca HTML vindo do armazenamento)
    lista.replaceChildren(...vistos.map((jogo) => {
        const li = document.createElement('li');
        const a = document.createElement('a');
        a.href = jogo.url;
        if (jogo.capa && /^(https:\/\/|\/)/.test(jogo.capa)) {
            const img = document.createElement('img');
            img.src = jogo.capa;
            img.alt = '';
            img.loading = 'lazy';
            img.decoding = 'async';
            a.append(img);
        } else {
            const vazio = document.createElement('span');
            vazio.className = 'gaveta__visto-vazio bg-secondary';
            a.append(vazio);
        }
        const nome = document.createElement('span');
        nome.textContent = jogo.nome;
        a.append(nome);
        li.append(a);
        return li;
    }));
    seccao.hidden = vistos.length === 0;
}

/** "Nesta página": títulos de secção (h2 com id) e separadores da página atual. */
function montarNestaPagina(gaveta) {
    const seccao = gaveta.querySelector('[data-nesta-pagina]');
    const lista = gaveta.querySelector('[data-nesta-pagina-lista]');
    const conteudo = document.getElementById('conteudo');
    if (!seccao || !lista || !conteudo) return;

    const itens = [];

    // Separadores (ex.: os jogos da zona de descanso): carregar no atalho muda de separador
    conteudo.querySelectorAll('[data-separadores] [role="tab"]').forEach((separador) => {
        const botao = document.createElement('button');
        botao.type = 'button';
        botao.textContent = separador.textContent.trim().replace(/\s+/g, ' ');
        botao.addEventListener('click', () => {
            fecharGaveta();
            separador.click();
            separador.scrollIntoView({ block: 'center' });
            separador.focus({ preventScroll: true });
        });
        itens.push(botao);
    });

    // Secções da página: h2 com id (ou o id da secção que eles legendam)
    conteudo.querySelectorAll('h2').forEach((titulo) => {
        if (titulo.closest('.sr-only') || titulo.classList.contains('sr-only') || titulo.closest('[hidden]')) return;
        const alvo = titulo.id ? titulo : titulo.closest('section[id]');
        if (!alvo?.id) return;
        const a = document.createElement('a');
        a.href = `#${alvo.id}`;
        a.textContent = titulo.textContent.trim().replace(/\s+/g, ' ');
        a.addEventListener('click', () => fecharGaveta());
        itens.push(a);
    });

    lista.replaceChildren(...itens.map((item) => {
        const li = document.createElement('li');
        li.append(item);
        return li;
    }));
    if (itens.length) seccao.hidden = false;
}

/** Pesquisa da gaveta: os botões "Jogos / Estúdios / Editoras" mudam o destino do formulário. */
function iniciarPesquisaGaveta(gaveta) {
    const formulario = gaveta.querySelector('[data-gaveta-pesquisa]');
    if (!formulario) return;
    const campo = formulario.querySelector('input[name="search"]');
    formulario.querySelectorAll('[data-alvo]').forEach((botao) => {
        botao.addEventListener('click', () => {
            formulario.querySelectorAll('[data-alvo]').forEach((outro) => outro.setAttribute('aria-pressed', String(outro === botao)));
            formulario.action = botao.dataset.alvo;
            campo.placeholder = `Pesquisar ${botao.dataset.alvoNome}…`;
            campo.focus();
        });
    });
}

let gavetaAtual = null;

function botoesAbrir() {
    return document.querySelectorAll('[data-gaveta-abrir]');
}

function estaFixa() {
    return document.documentElement.classList.contains('gaveta-fixa') && computador.matches && document.body.dataset.navegacao === 'gaveta';
}

function abrirGaveta(origem) {
    const gaveta = gavetaAtual;
    if (!gaveta) return;
    if (estaFixa()) {
        gaveta.querySelector('#gaveta-pesquisa')?.focus();
        return;
    }
    if (gaveta.open) return;
    desenharVistos(gaveta);
    gaveta.showModal();
    gaveta.__origem = origem;
    botoesAbrir().forEach((b) => b.setAttribute('aria-expanded', 'true'));
}

function fecharGaveta() {
    const gaveta = gavetaAtual;
    if (!gaveta?.open || estaFixa()) return;
    gaveta.close();
}

function aplicarFixa(gaveta) {
    const fixa = estaFixa();
    gaveta.querySelector('[data-gaveta-fixar]')?.setAttribute('aria-pressed', String(fixa));
    if (fixa) {
        if (gaveta.open && gaveta.matches(':modal')) gaveta.close();
        if (!gaveta.open) {
            desenharVistos(gaveta);
            const focoAntes = document.activeElement;
            gaveta.show(); // não modal: a página continua utilizável ao lado
            // show() põe o foco dentro da gaveta; ao carregar a página não queremos isso
            if (gaveta.contains(document.activeElement) && !gaveta.contains(focoAntes)) {
                document.activeElement.blur();
                focoAntes?.focus?.({ preventScroll: true });
            }
        }
        gaveta.setAttribute('aria-label', 'Menu fixo');
    } else {
        gaveta.removeAttribute('aria-label');
        if (gaveta.open && !gaveta.matches(':modal')) gaveta.close();
    }
}

function iniciarPilula() {
    const cabecalho = document.querySelector('[data-cabecalho]');
    const pilula = document.querySelector('[data-pilula]');
    if (!cabecalho || !pilula) return;

    const observador = new IntersectionObserver(([entrada]) => {
        const visivel = !entrada.isIntersecting;
        pilula.classList.toggle('is-visivel', visivel);
        pilula.toggleAttribute('inert', !visivel);
    });
    observador.observe(cabecalho);

    pilula.querySelector('[data-voltar-topo]')?.addEventListener('click', () => {
        window.scrollTo({ top: 0, behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
        document.getElementById('conteudo')?.focus?.({ preventScroll: true });
    });
}

export function iniciarNavegacao() {
    registarVisto();

    const gaveta = document.querySelector('[data-gaveta]');
    if (!gaveta || typeof gaveta.showModal !== 'function') return;
    gavetaAtual = gaveta;

    montarNestaPagina(gaveta);
    iniciarPesquisaGaveta(gaveta);
    iniciarPilula();

    botoesAbrir().forEach((botao) => botao.addEventListener('click', () => abrirGaveta(botao)));
    gaveta.querySelector('[data-gaveta-fechar]')?.addEventListener('click', () => {
        if (estaFixa()) {
            // Fechar a gaveta fixa = deixar de a fixar
            document.documentElement.classList.remove('gaveta-fixa');
            guardar(CHAVE_FIXA, 0);
            aplicarFixa(gaveta);
            return;
        }
        fecharGaveta();
    });

    // Clique no fundo escuro (fora do painel) fecha
    gaveta.addEventListener('click', (evento) => {
        if (evento.target === gaveta && gaveta.matches(':modal')) {
            const caixa = gaveta.getBoundingClientRect();
            const dentro = evento.clientX >= caixa.left && evento.clientX <= caixa.right && evento.clientY >= caixa.top && evento.clientY <= caixa.bottom;
            if (!dentro) fecharGaveta();
        }
    });

    gaveta.addEventListener('close', () => {
        botoesAbrir().forEach((b) => b.setAttribute('aria-expanded', 'false'));
        // O foco volta ao botão que abriu (o browser já o faz, isto cobre a pílula escondida)
        const origem = gaveta.__origem;
        if (origem && !origem.closest('[inert]')) origem.focus({ preventScroll: true });
    });

    // Atalhos "Nesta página" definidos pela própria página (ex.: géneros do catálogo)
    gaveta.querySelectorAll('[data-nesta-pagina] a[href]').forEach((a) => a.addEventListener('click', () => fecharGaveta()));

    gaveta.querySelector('[data-gaveta-fixar]')?.addEventListener('click', () => {
        const fixar = !document.documentElement.classList.contains('gaveta-fixa');
        document.documentElement.classList.toggle('gaveta-fixa', fixar);
        guardar(CHAVE_FIXA, fixar ? 1 : 0);
        aplicarFixa(gaveta);
        if (fixar) gaveta.querySelector('[data-gaveta-fixar]')?.focus();
    });

    aplicarFixa(gaveta);
    computador.addEventListener('change', () => aplicarFixa(gaveta));
}
