/**
 * Sugestões enquanto se escreve nas caixas de pesquisa das listas:
 * <input data-sugestoes="jogos|estudios|editoras|plataformas"> (com
 * data-sugestoes-familia="playstation", só os jogos dessa família).
 *
 * - A partir de 2 letras, pede ao servidor até 6 nomes (GET
 *   /pesquisa/sugestoes) e mostra-os por baixo da caixa; a parte escrita
 *   aparece a negrito.
 * - Setas escolhem, Enter abre a sugestão escolhida (ou pesquisa, se
 *   nenhuma estiver escolhida), Esc fecha. Clique também abre.
 * - A última linha é sempre "Pesquisar «texto»", que envia o formulário
 *   (o filtro normal da lista).
 * - Segue o padrão "combobox" do WAI-ARIA para leitores de ecrã.
 *
 * A lista fica no <body> (ou dentro do <dialog> da gaveta) com posição
 * fixa: os cabeçalhos das páginas têm overflow escondido e cortavam-na.
 * Tudo é inserido com textContent (nunca HTML vindo do servidor).
 */
const MIN_LETRAS = 2;
let contador = 0;

function destacar(nome, texto) {
    const fragmento = document.createDocumentFragment();
    const i = nome.toLocaleLowerCase('pt').indexOf(texto.toLocaleLowerCase('pt'));
    if (i < 0) {
        fragmento.append(nome);
        return fragmento;
    }
    const forte = document.createElement('strong');
    forte.textContent = nome.slice(i, i + texto.length);
    fragmento.append(nome.slice(0, i), forte, nome.slice(i + texto.length));
    return fragmento;
}

function iniciarCampo(campo, url) {
    const id = `sugestoes-${++contador}`;
    const contentor = campo.closest('dialog') || document.body;
    const lista = document.createElement('ul');
    lista.id = id;
    lista.className = 'sugestoes';
    lista.setAttribute('role', 'listbox');
    lista.setAttribute('aria-label', 'Sugestões');
    lista.hidden = true;
    contentor.append(lista);

    campo.setAttribute('role', 'combobox');
    campo.setAttribute('aria-autocomplete', 'list');
    campo.setAttribute('aria-controls', id);
    campo.setAttribute('aria-expanded', 'false');

    let ativa = -1;
    let pedidoAtual = 0;
    let temporizador = 0;
    let opcoes = [];

    const posicionar = () => {
        const caixa = campo.closest('.field-search')?.getBoundingClientRect() ?? campo.getBoundingClientRect();
        const base = contentor === document.body ? { top: 0, left: 0 } : contentor.getBoundingClientRect();
        lista.style.top = `${caixa.bottom - base.top + 6}px`;
        lista.style.left = `${caixa.left - base.left}px`;
        lista.style.width = `${Math.max(caixa.width, 280)}px`;
    };

    const fechar = () => {
        lista.hidden = true;
        campo.setAttribute('aria-expanded', 'false');
        campo.removeAttribute('aria-activedescendant');
        ativa = -1;
    };

    const marcar = (indice) => {
        ativa = indice;
        opcoes.forEach((opcao, i) => opcao.setAttribute('aria-selected', String(i === indice)));
        if (indice >= 0) {
            campo.setAttribute('aria-activedescendant', opcoes[indice].id);
            opcoes[indice].scrollIntoView({ block: 'nearest' });
        } else {
            campo.removeAttribute('aria-activedescendant');
        }
    };

    const escolher = (opcao) => {
        if (!opcao) return;
        if (opcao.dataset.url) {
            location.href = opcao.dataset.url;
        } else {
            fechar();
            campo.form?.requestSubmit();
        }
    };

    const desenhar = (sugestoes, texto) => {
        const linhas = sugestoes.map((item, i) => {
            const li = document.createElement('li');
            li.id = `${id}-${i}`;
            li.setAttribute('role', 'option');
            li.dataset.url = item.url;
            li.className = 'sugestoes__opcao';
            // Sem imagem (ou imagem em falta): a primeira letra do nome
            const vazio = document.createElement('span');
            vazio.className = 'sugestoes__vazio';
            vazio.setAttribute('aria-hidden', 'true');
            vazio.textContent = item.nome.slice(0, 1).toUpperCase();
            if (item.capa) {
                const img = document.createElement('img');
                img.src = item.capa;
                img.alt = '';
                img.loading = 'lazy';
                img.addEventListener('error', () => img.replaceWith(vazio), { once: true });
                li.append(img);
            } else {
                li.append(vazio);
            }
            const textos = document.createElement('span');
            textos.className = 'sugestoes__textos';
            const nome = document.createElement('span');
            nome.className = 'sugestoes__nome';
            nome.append(destacar(item.nome, texto));
            const detalhe = document.createElement('span');
            detalhe.className = 'sugestoes__detalhe';
            detalhe.textContent = item.detalhe;
            textos.append(nome, detalhe);
            li.append(textos);
            return li;
        });

        // Última linha: pesquisar o texto na lista (o filtro normal)
        const pesquisar = document.createElement('li');
        pesquisar.id = `${id}-pesquisar`;
        pesquisar.setAttribute('role', 'option');
        pesquisar.className = 'sugestoes__opcao sugestoes__opcao--pesquisar';
        pesquisar.textContent = sugestoes.length ? `Pesquisar «${texto}»` : `Sem sugestões. Pesquisar «${texto}»`;
        linhas.push(pesquisar);

        opcoes = linhas;
        lista.replaceChildren(...linhas);
        posicionar();
        lista.hidden = false;
        campo.setAttribute('aria-expanded', 'true');
        marcar(-1);
    };

    const procurar = async () => {
        const texto = campo.value.trim();
        if (texto.length < MIN_LETRAS) {
            fechar();
            return;
        }
        const pedido = ++pedidoAtual;
        try {
            const familia = campo.dataset.sugestoesFamilia ? `&familia=${encodeURIComponent(campo.dataset.sugestoesFamilia)}` : '';
            const endereco = `${url}?tipo=${encodeURIComponent(campo.dataset.sugestoes)}&q=${encodeURIComponent(texto)}${familia}`;
            const resposta = await fetch(endereco, { headers: { Accept: 'application/json' } });
            if (!resposta.ok) throw new Error(String(resposta.status));
            const { sugestoes } = await resposta.json();
            // Uma resposta antiga que chegou depois de outra mais nova é ignorada
            if (pedido === pedidoAtual && document.activeElement === campo) desenhar(sugestoes ?? [], texto);
        } catch {
            fechar(); // sem sugestões, a pesquisa normal continua a funcionar
        }
    };

    campo.addEventListener('input', () => {
        clearTimeout(temporizador);
        temporizador = setTimeout(procurar, 180);
    });
    campo.addEventListener('focus', () => {
        if (campo.value.trim().length >= MIN_LETRAS) procurar();
    });
    campo.addEventListener('blur', () => setTimeout(fechar, 120));

    campo.addEventListener('keydown', (evento) => {
        if (lista.hidden) return;
        if (evento.key === 'ArrowDown') {
            evento.preventDefault();
            marcar((ativa + 1) % opcoes.length);
        } else if (evento.key === 'ArrowUp') {
            evento.preventDefault();
            marcar(ativa <= 0 ? opcoes.length - 1 : ativa - 1);
        } else if (evento.key === 'Enter' && ativa >= 0) {
            evento.preventDefault();
            escolher(opcoes[ativa]);
        } else if (evento.key === 'Escape') {
            evento.preventDefault();
            evento.stopPropagation(); // não fecha a gaveta junto
            fechar();
        }
    });

    // mousedown (e não click): o campo não perde o foco antes de escolher
    lista.addEventListener('mousedown', (evento) => {
        const opcao = evento.target.closest('[role="option"]');
        if (!opcao) return;
        evento.preventDefault();
        escolher(opcao);
    });

    window.addEventListener('resize', () => lista.hidden || posicionar());
    window.addEventListener('scroll', () => lista.hidden || posicionar(), { passive: true });
}

export function iniciarSugestoes() {
    const url = document.querySelector('meta[name="url-sugestoes"]')?.content;
    if (!url) return;
    document.querySelectorAll('input[data-sugestoes]').forEach((campo) => iniciarCampo(campo, url));
}
