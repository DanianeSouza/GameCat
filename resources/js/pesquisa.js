/**
 * Pesquisa rápida: caixa de diálogo com resultados enquanto se escreve.
 *
 *  - Abre com Ctrl+K (⌘K no Mac), com "/" ou com os botões [data-pesquisa-abrir].
 *  - Setas ↑/↓ escolhem o resultado, Enter abre-o, Esc fecha.
 *  - Os resultados vêm de GET /pesquisa?q=... (PesquisaController) em JSON
 *    e são inseridos com textContent (nunca innerHTML), por isso um nome
 *    de jogo com HTML aparece como texto e não é executado.
 *
 * Com sessão iniciada, a caixa vazia mostra as pesquisas recentes e cada
 * resultado aberto guarda a pesquisa no histórico (POST [data-guardar]).
 *
 * Padrão de acessibilidade: input com role="combobox" + lista role="listbox"
 * (WAI-ARIA "combobox with listbox popup"), anúncios em aria-live.
 */
import { tokenCsrf } from './utilidades.js';
const ESPERA_MS = 180; // espera depois da última tecla antes de pesquisar

export function iniciarPesquisaRapida() {
    const dialogo = document.getElementById('pesquisa-rapida');
    if (!dialogo) return;

    const campo = dialogo.querySelector('[data-pesquisa-campo]');
    const lista = dialogo.querySelector('[data-pesquisa-lista]');
    const estado = dialogo.querySelector('[data-pesquisa-estado]');
    const titulo = dialogo.querySelector('[data-pesquisa-titulo]');
    const url = dialogo.dataset.url;
    const urlGuardar = dialogo.dataset.guardar; // só existe com sessão iniciada
    const token = tokenCsrf();

    let opcoes = [];
    let ativa = -1;
    let temporizador = null;
    let pedido = null;

    const abrir = () => {
        if (dialogo.open) return;
        dialogo.showModal();
        campo.select();
        procurar(campo.value);
    };

    const fechar = () => dialogo.open && dialogo.close();

    // ---------- Desenhar resultados ----------

    const criarOpcao = (item, tipo, indice) => {
        const li = document.createElement('li');
        li.setAttribute('role', 'option');
        li.id = `pesquisa-opcao-${indice}`;
        li.setAttribute('aria-selected', 'false');
        li.className = 'pesquisa__opcao';
        li.dataset.url = item.url;

        const imagem = document.createElement('span');
        imagem.className = tipo === 'jogo' ? 'pesquisa__capa' : 'pesquisa__capa pesquisa__capa--estudio';
        if (item.capa) {
            const img = document.createElement('img');
            img.src = item.capa;
            img.alt = '';
            img.loading = 'lazy';
            imagem.append(img);
        } else {
            imagem.textContent = item.nome.charAt(0).toUpperCase();
        }

        const texto = document.createElement('span');
        texto.className = 'min-w-0 flex-1';
        const nome = document.createElement('span');
        nome.className = 'block truncate font-semibold text-foreground';
        nome.textContent = item.nome;
        const detalhe = document.createElement('span');
        detalhe.className = 'block truncate text-xs text-muted-foreground';
        detalhe.textContent = (tipo === 'estudio' ? 'Estúdio · ' : '') + item.detalhe;
        texto.append(nome, detalhe);

        const seta = document.createElement('i');
        seta.dataset.lucide = 'corner-down-left';
        seta.className = 'pesquisa__enter h-4 w-4 text-muted-foreground';

        li.append(imagem, texto, seta);
        li.addEventListener('click', () => irPara(item.url));
        li.addEventListener('mousemove', () => marcar(indice));
        return li;
    };

    /** Guarda a pesquisa no histórico (sem esperar) e abre a página. */
    const irPara = (destino) => {
        const termo = campo.value.trim();
        if (urlGuardar && termo.length >= 2) {
            fetch(urlGuardar, {
                method: 'POST',
                keepalive: true, // o pedido continua mesmo depois de mudar de página
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token },
                body: JSON.stringify({ termo }),
            }).catch(() => {});
        }
        window.location.href = destino;
    };

    /** Linha de uma pesquisa recente: ao escolher, volta a pesquisar esse texto. */
    const criarRecente = (termo, indice) => {
        const li = document.createElement('li');
        li.setAttribute('role', 'option');
        li.id = `pesquisa-opcao-${indice}`;
        li.setAttribute('aria-selected', 'false');
        li.className = 'pesquisa__opcao';
        li.dataset.termo = termo;

        const icone = document.createElement('span');
        icone.className = 'pesquisa__capa pesquisa__capa--recente';
        const relogio = document.createElement('i');
        relogio.dataset.lucide = 'history';
        relogio.className = 'h-4 w-4';
        icone.append(relogio);

        const texto = document.createElement('span');
        texto.className = 'min-w-0 flex-1 truncate font-semibold text-foreground';
        texto.textContent = termo;

        li.append(icone, texto);
        li.addEventListener('click', () => usarRecente(termo));
        li.addEventListener('mousemove', () => marcar(indice));
        return li;
    };

    const usarRecente = (termo) => {
        campo.value = termo;
        procurar(termo);
        campo.focus();
    };

    const cabecalhoGrupo = (rotulo, acao) => {
        const li = document.createElement('li');
        li.setAttribute('role', 'presentation');
        li.className = 'pesquisa__grupo';
        const span = document.createElement('span');
        span.textContent = rotulo;
        li.append(span);
        if (acao) li.append(acao);
        return li;
    };

    const limparHistorico = async () => {
        await fetch(urlGuardar, {
            method: 'DELETE',
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': token },
        }).catch(() => {});
        procurar('');
        campo.focus();
    };

    const mostrar = (dados, texto) => {
        lista.replaceChildren();
        const recentes = !texto && dados.recentes?.length ? dados.recentes : [];

        if (recentes.length) {
            const limpar = document.createElement('button');
            limpar.type = 'button';
            limpar.className = 'pesquisa__limpar';
            limpar.textContent = 'Limpar';
            limpar.addEventListener('click', limparHistorico);
            lista.append(cabecalhoGrupo('Pesquisas recentes', limpar));
        }
        const linhasRecentes = recentes.map((termo, i) => criarRecente(termo, i));
        lista.append(...linhasRecentes);

        const itens = [
            ...dados.jogos.map((item) => ({ item, tipo: 'jogo' })),
            ...dados.estudios.map((item) => ({ item, tipo: 'estudio' })),
        ];
        const linhasResultados = itens.map(({ item, tipo }, i) => criarOpcao(item, tipo, i + linhasRecentes.length));
        if (recentes.length && linhasResultados.length) {
            lista.append(cabecalhoGrupo(dados.sugestoes ? 'Em destaque' : 'Resultados'));
        }
        lista.append(...linhasResultados);
        opcoes = [...linhasRecentes, ...linhasResultados];
        window.desenharIcones?.();

        titulo.textContent = dados.sugestoes ? 'Em destaque' : 'Resultados';
        titulo.hidden = opcoes.length === 0 || recentes.length > 0;

        if (opcoes.length === 0) {
            const vazio = document.createElement('li');
            vazio.className = 'pesquisa__vazio';
            vazio.textContent = `Nada encontrado para "${texto}".`;
            lista.append(vazio);
        }

        estado.textContent = opcoes.length
            ? `${opcoes.length} resultado${opcoes.length === 1 ? '' : 's'}. Usa as setas para escolher.`
            : 'Sem resultados.';
        campo.setAttribute('aria-expanded', String(opcoes.length > 0));
        marcar(opcoes.length ? 0 : -1);
    };

    const mostrarCarregamento = () => {
        dialogo.setAttribute('aria-busy', 'true');
        if (lista.children.length) return; // mantém os resultados antigos até chegarem os novos
        lista.replaceChildren(...Array.from({ length: 4 }, () => {
            const li = document.createElement('li');
            li.className = 'pesquisa__esqueleto';
            li.setAttribute('aria-hidden', 'true');
            return li;
        }));
    };

    const mostrarErro = () => {
        const li = document.createElement('li');
        li.className = 'pesquisa__vazio';
        li.textContent = 'Não foi possível pesquisar. Verifica a ligação e tenta outra vez.';
        lista.replaceChildren(li);
        opcoes = [];
        estado.textContent = li.textContent;
    };

    const marcar = (indice) => {
        opcoes[ativa]?.setAttribute('aria-selected', 'false');
        ativa = indice;
        const opcao = opcoes[ativa];
        if (opcao) {
            opcao.setAttribute('aria-selected', 'true');
            opcao.scrollIntoView({ block: 'nearest' });
            campo.setAttribute('aria-activedescendant', opcao.id);
        } else {
            campo.removeAttribute('aria-activedescendant');
        }
    };

    // ---------- Pedidos ----------

    async function procurar(texto) {
        pedido?.abort(); // só interessa a resposta da última tecla
        pedido = new AbortController();
        mostrarCarregamento();

        try {
            const resposta = await fetch(`${url}?q=${encodeURIComponent(texto.trim())}`, {
                headers: { Accept: 'application/json' },
                signal: pedido.signal,
            });
            if (!resposta.ok) throw new Error(resposta.status);
            mostrar(await resposta.json(), texto.trim());
        } catch (erro) {
            if (erro.name !== 'AbortError') mostrarErro();
        } finally {
            dialogo.removeAttribute('aria-busy');
        }
    }

    // ---------- Eventos ----------

    campo.addEventListener('input', () => {
        clearTimeout(temporizador);
        temporizador = setTimeout(() => procurar(campo.value), ESPERA_MS);
    });

    campo.addEventListener('keydown', (evento) => {
        if (evento.key === 'ArrowDown' || evento.key === 'ArrowUp') {
            evento.preventDefault();
            if (!opcoes.length) return;
            const passo = evento.key === 'ArrowDown' ? 1 : -1;
            marcar((ativa + passo + opcoes.length) % opcoes.length);
        } else if (evento.key === 'Enter' && opcoes[ativa]) {
            evento.preventDefault();
            const opcao = opcoes[ativa];
            opcao.dataset.termo ? usarRecente(opcao.dataset.termo) : irPara(opcao.dataset.url);
        }
    });

    // Clicar fora da caixa (no fundo escurecido) fecha
    dialogo.addEventListener('click', (evento) => {
        if (evento.target === dialogo) fechar();
    });

    document.querySelectorAll('[data-pesquisa-abrir]').forEach((botao) => botao.addEventListener('click', abrir));

    document.addEventListener('keydown', (evento) => {
        const aEscrever = evento.target.closest?.('input, textarea, select, [contenteditable="true"]');
        if ((evento.ctrlKey || evento.metaKey) && evento.key.toLowerCase() === 'k') {
            evento.preventDefault();
            dialogo.open ? fechar() : abrir();
        } else if (evento.key === '/' && !aEscrever && !dialogo.open) {
            evento.preventDefault();
            abrir();
        }
    });
}
