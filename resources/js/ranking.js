/**
 * Ranking dos jogos da zona de descanso (só com sessão iniciada).
 *
 * <ol data-ranking="corredor" data-url="..." data-enviar="..."> mostra o
 * top 10 (vindo do servidor em JSON) e o melhor resultado da pessoa. Quando
 * um jogo começa, emite "gamecat:partida" e o servidor anota a hora de
 * início; quando acaba, emite "gamecat:pontuacao", a pontuação é enviada
 * (o servidor confirma que cabe no tempo jogado) e o ranking é desenhado de
 * novo. Os nomes entram com textContent (nunca HTML).
 */
import { tokenCsrf as token } from './utilidades.js';

// Diamante em píxeis para o pódio. 'c' = cor do lugar, 'b' = brilho, 's' = sombra
const DIAMANTE = [
    '..cccc..',
    '.cbcccc.',
    'cbccccsc',
    '.ccccss.',
    '..ccss..',
    '...cs...',
];
const CORES_PODIO = [
    { c: 'var(--color-gold)', s: '#c99a1e' }, // 1.º
    { c: 'var(--color-prata)', s: '#8f99b8' }, // 2.º
    { c: 'var(--color-bronze)', s: '#a8653a' }, // 3.º
];

function diamante(lugar) {
    const ns = 'http://www.w3.org/2000/svg';
    const svg = document.createElementNS(ns, 'svg');
    svg.setAttribute('viewBox', '0 0 8 6');
    svg.setAttribute('class', 'ranking__diamante');
    svg.setAttribute('aria-hidden', 'true');
    svg.setAttribute('shape-rendering', 'crispEdges');
    const cores = CORES_PODIO[lugar - 1];
    DIAMANTE.forEach((linha, y) => [...linha].forEach((ch, x) => {
        if (ch === '.') return;
        const r = document.createElementNS(ns, 'rect');
        r.setAttribute('x', x); r.setAttribute('y', y); r.setAttribute('width', 1); r.setAttribute('height', 1);
        r.setAttribute('fill', ch === 'b' ? '#ffffff' : ch === 's' ? cores.s : cores.c);
        svg.append(r);
    }));
    return svg;
}

function desenhar(painel, dados, mensagem = '') {
    const lista = painel.querySelector('[data-ranking-lista]');
    const meu = painel.querySelector('[data-ranking-meu]');
    const aviso = painel.querySelector('[data-ranking-aviso]');

    lista.replaceChildren(...(dados.top.length ? dados.top.map((linha) => {
        const li = document.createElement('li');
        li.className = `ranking__linha${linha.eu ? ' is-eu' : ''}`;
        const posicao = document.createElement('span');
        posicao.className = 'ranking__posicao';
        // Pódio: diamante em píxeis (ouro, prata, bronze); o resto, o número em letra de píxeis
        if (linha.posicao <= 3) {
            posicao.append(diamante(linha.posicao), Object.assign(document.createElement('span'), { className: 'sr-only', textContent: `${linha.posicao}.º lugar` }));
        } else {
            posicao.textContent = String(linha.posicao).padStart(2, '0');
        }
        const nome = document.createElement('span');
        nome.className = 'min-w-0 flex-1 truncate';
        nome.textContent = linha.nome + (linha.eu ? ' (tu)' : '');
        const pontos = document.createElement('span');
        pontos.className = 'font-display font-bold tabular-nums';
        pontos.textContent = linha.pontos.toLocaleString('pt-PT');
        li.append(posicao, nome, pontos);
        return li;
    }) : [Object.assign(document.createElement('li'), { className: 'text-sm text-muted-foreground', textContent: 'Ainda ninguém jogou. Sê o primeiro!' })]));

    meu.textContent = dados.meu !== null ? `O teu melhor: ${dados.meu.toLocaleString('pt-PT')} pontos (${dados.posicao}.º lugar)` : 'Ainda não tens pontuação.';
    if (aviso) aviso.textContent = mensagem;
}

export function iniciarRankings() {
    const paineis = [...document.querySelectorAll('[data-ranking]')];
    if (!paineis.length) return;

    paineis.forEach(async (painel) => {
        try {
            const resposta = await fetch(painel.dataset.url, { headers: { Accept: 'application/json' } });
            if (!resposta.ok) throw new Error(String(resposta.status));
            const dados = await resposta.json();
            painel.dataset.melhor = dados.meu ?? 0;
            desenhar(painel, dados);
        } catch {
            painel.querySelector('[data-ranking-meu]').textContent = 'Não foi possível carregar o ranking.';
        }
    });

    const enviar = (url, corpo) => fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token() },
        body: JSON.stringify(corpo),
    });

    // Início de partida: o pedido fica guardado para a pontuação esperar por ele
    const partidas = new Map();
    window.addEventListener('gamecat:partida', (evento) => {
        const { jogo } = evento.detail;
        const painel = paineis.find((p) => p.dataset.ranking === jogo);
        if (!painel) return;
        partidas.set(jogo, enviar(painel.dataset.partida, { jogo }).catch(() => null));
    });

    window.addEventListener('gamecat:pontuacao', async (evento) => {
        const { jogo, pontos } = evento.detail;
        const painel = paineis.find((p) => p.dataset.ranking === jogo);
        if (!painel || !pontos) return;
        const anterior = Number(painel.dataset.melhor || 0);

        try {
            await partidas.get(jogo);
            partidas.delete(jogo);
            const resposta = await enviar(painel.dataset.enviar, { jogo, pontos });
            if (!resposta.ok) {
                // Antes falhava em silêncio: agora a pessoa sabe que não contou
                const erro = await resposta.json().catch(() => ({}));
                const aviso = painel.querySelector('[data-ranking-aviso]');
                if (aviso) aviso.textContent = resposta.status === 429 ? 'Muitas partidas seguidas: esta não contou.' : (erro.message || 'Esta partida não contou para o ranking.');
                return;
            }
            const dados = await resposta.json();
            painel.dataset.melhor = dados.meu ?? 0;
            desenhar(painel, dados, pontos > anterior && anterior > 0 ? 'Novo recorde pessoal.' : `Partida guardada: ${pontos.toLocaleString('pt-PT')} pontos.`);
        } catch {
            const aviso = painel.querySelector('[data-ranking-aviso]');
            if (aviso) aviso.textContent = 'Sem ligação: esta partida não contou para o ranking.';
        }
    });
}
