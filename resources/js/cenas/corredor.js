/**
 * "Gato corredor": mini jogo ao estilo do dinossauro do Chrome sem internet.
 * Usado no "Recuperar password" e na zona de descanso.
 *
 * Controlos (teclado do PC ou toque):
 *  - Espaço, ↑ ou W: saltar (e começar / recomeçar)
 *  - ↓ ou S (manter): abaixar, para passar por baixo dos drones
 *  - Clique/toque na metade de cima: saltar; na metade de baixo: abaixar
 *
 * props.progressivo (zona de descanso, com sessão): sobe de nível a cada
 * 400 pontos (mais rápido, obstáculos mais juntos, drones duplos) e a
 * pontuação final vai para o ranking (evento "gamecat:pontuacao").
 * Sem sessão o jogo é sempre igual e o recorde fica só no browser.
 */
import { aleatorio, criarCena, rgba, teclaParaJogo } from './base.js';
import { efeito, musica } from './som.js';

// Gato de perfil, virado para a direita. '#' corpo, 'e' olho, 'p' nariz.
const CORPO = [
    '...........#...#',
    '...........##.##',
    '#..........#####',
    '#..........##e##',
    '.#.........####p',
    '.#.###########..',
    '..############..',
    '..###########...',
];
const PERNAS = [
    ['...#.#....#.#...', '..#...#..#...#..'],
    ['..#...#..#...#..', '...#.#....#.#...'],
];
const PERNAS_SALTO = ['..#.#......#.#..', '.#..........#...'];
const BUG = ['.#....#.', '..#..#..', '.######.', '##.##.##', '########', '.######.', '#.#..#.#'];
const DRONE = ['#......#', '########', '.##..##.', '..####..', '...##...'];

const CHAVE_RECORDE = 'gamecat.corredor.recorde';

function lerRecorde() {
    try {
        return Number(localStorage.getItem(CHAVE_RECORDE)) || 0;
    } catch {
        return 0;
    }
}

function guardarRecorde(valor) {
    try {
        localStorage.setItem(CHAVE_RECORDE, String(valor));
    } catch {
        /* sem armazenamento: o recorde dura só esta visita */
    }
}

function preparar(linhas, p, cores) {
    const margem = p * 2;
    const c = document.createElement('canvas');
    c.width = linhas[0].length * p + margem * 2;
    c.height = linhas.length * p + margem * 2;
    const g = c.getContext('2d');
    g.shadowColor = cores['#'];
    g.shadowBlur = p * 1.5;
    linhas.forEach((linha, y) => [...linha].forEach((ch, x) => {
        if (ch === '.') return;
        g.fillStyle = cores[ch] || cores['#'];
        g.fillRect(margem + x * p, margem + y * p, p, p);
    }));
    return { imagem: c, margem, largura: linhas[0].length * p, altura: linhas.length * p };
}

export default function montar(elemento, props = {}) {
    const progressivo = Boolean(props.progressivo);
    const coresGato = { '#': '#22d3ee', e: '#0b1026', p: '#ff7eb6' };

    let p = 4;
    let chao = 0;
    let sprites = {};
    let estado = 'espera'; // espera | jogo | fim
    let gato = {};
    let obstaculos = [];
    let estrelas = [];
    let tracos = [];
    let velocidade = 0;
    let distancia = 0;
    let proximo = 0;
    let nivel = 1;
    let avisoNivel = 0;
    let recorde = lerRecorde();
    let tempoFim = 0;
    let abaixar = false;
    let pararMusica = null;
    let ultimosPontos = 0;

    const pontos = () => Math.floor(distancia / (p * 4));
    const alturaGato = () => (abaixar && noChao() ? Math.round(sprites.corpo.altura * 0.55) : sprites.corpo.altura) + sprites.pernas[0].altura;
    const noChao = () => gato.y >= chao - 0.5;

    function reiniciar() {
        obstaculos = [];
        velocidade = p * 65;
        distancia = 0;
        proximo = 0.9;
        nivel = 1;
        ultimosPontos = 0;
        gato = { y: chao, vy: 0, quadro: 0, relogio: 0 }; // y = linha dos pés
    }

    function comecar() {
        estado = 'jogo';
        reiniciar();
        // O servidor marca a hora de início (o ranking confirma que a pontuação é possível)
        if (progressivo) window.dispatchEvent(new CustomEvent('gamecat:partida', { detail: { jogo: 'corredor' } }));
        pararMusica?.();
        pararMusica = musica('corrida');
    }

    function saltar() {
        if (estado === 'espera') return comecar();
        if (estado === 'fim') {
            if (performance.now() - tempoFim > 450) comecar(); // evita recomeçar sem querer
            return;
        }
        if (noChao()) {
            gato.vy = -p * 185;
            efeito('salto');
        }
    }

    function terminar() {
        estado = 'fim';
        tempoFim = performance.now();
        pararMusica?.();
        pararMusica = null;
        efeito('fim');
        if (pontos() > recorde) {
            recorde = pontos();
            guardarRecorde(recorde);
        }
        if (progressivo) {
            window.dispatchEvent(new CustomEvent('gamecat:pontuacao', { detail: { jogo: 'corredor', pontos: pontos() } }));
        }
    }

    function iniciar(cena) {
        p = Math.max(3, Math.min(6, Math.round(cena.altura / 80)));
        chao = Math.round(cena.altura * 0.76);
        sprites = {
            corpo: preparar(CORPO, p, coresGato),
            pernas: PERNAS.map((par) => preparar(par, p, coresGato)),
            pernasSalto: preparar(PERNAS_SALTO, p, coresGato),
            bug: preparar(BUG, p, { '#': '#ff3ec9' }),
            drone: preparar(DRONE, p, { '#': '#a78bfa' }),
        };
        estrelas = Array.from({ length: 50 }, () => ({ x: aleatorio(0, cena.largura), y: aleatorio(0, chao * 0.85), v: aleatorio(0.05, 0.25), fase: aleatorio(0, 6) }));
        tracos = Array.from({ length: 24 }, () => ({ x: aleatorio(0, cena.largura), y: chao + aleatorio(p * 2, p * 9), l: aleatorio(p, p * 5) }));
        reiniciar();
    }

    function atualizar(cena, dt) {
        if (avisoNivel > 0) avisoNivel -= dt;
        if (estado !== 'jogo') return;

        const maxima = progressivo ? p * (120 + nivel * 18) : p * 140;
        velocidade = Math.min(maxima, velocidade + p * (progressivo ? 2.2 + nivel * 0.4 : 1.6) * dt);
        distancia += velocidade * dt;

        if (Math.floor(pontos() / 100) > Math.floor(ultimosPontos / 100)) efeito('ponto');
        ultimosPontos = pontos();

        // Níveis (só no modo progressivo)
        if (progressivo && pontos() >= nivel * 400) {
            nivel++;
            avisoNivel = 1.5;
            efeito('nivel');
        }

        // Física do salto (y = pés)
        gato.vy += p * 620 * dt;
        gato.y += gato.vy * dt;
        if (gato.y > chao) {
            gato.y = chao;
            gato.vy = 0;
        }
        gato.relogio += dt;
        if (gato.relogio > 0.09) {
            gato.relogio = 0;
            gato.quadro ^= 1;
        }

        // Novos obstáculos
        proximo -= dt;
        if (proximo <= 0) {
            const comDrones = progressivo ? pontos() > 150 : pontos() > 300;
            const voador = comDrones && Math.random() < (progressivo ? 0.25 + nivel * 0.04 : 0.3);
            const duplo = Math.random() < (progressivo ? 0.2 + nivel * 0.05 : 0.22);
            obstaculos.push({ x: cena.largura + p * 4, tipo: voador ? 'drone' : 'bug', duplo });
            const aperto = progressivo ? Math.max(0.55, 1 - nivel * 0.07) : 1;
            proximo = (aleatorio(0.75, 1.6) * aperto * (p * 65)) / velocidade + 0.4;
        }

        // Colisões (caixas um pouco mais pequenas do que os desenhos, para ser justo)
        const xGato = cena.largura * 0.12;
        const altura = alturaGato();
        const caixaGato = { x: xGato + p * 2, y: gato.y - altura + p, l: sprites.corpo.largura - p * 4, a: altura - p * 2 };
        const alturaEmPe = sprites.corpo.altura + sprites.pernas[0].altura;
        for (const o of obstaculos) {
            o.x -= velocidade * dt;
            const s = sprites[o.tipo];
            // Drones voam à altura da cabeça: é preciso abaixar (saltar faz bater)
            o.y = o.tipo === 'drone' ? chao - alturaEmPe - s.altura * 0.25 : chao - s.altura;
            const largura = s.largura * (o.duplo ? 2 : 1) + (o.duplo ? p : 0);
            const caixa = { x: o.x + p, y: o.y + p, l: largura - p * 2, a: s.altura - p * 2 };
            if (caixaGato.x < caixa.x + caixa.l && caixaGato.x + caixaGato.l > caixa.x && caixaGato.y < caixa.y + caixa.a && caixaGato.y + caixaGato.a > caixa.y) {
                terminar();
                break;
            }
        }
        obstaculos = obstaculos.filter((o) => o.x > -p * 30);
    }

    function texto(ctx, conteudo, x, y, tamanho, cor, alinhamento = 'center') {
        ctx.font = `700 ${Math.round(tamanho)}px "Pixelify Sans Variable", ui-monospace, monospace`;
        ctx.textAlign = alinhamento;
        ctx.textBaseline = 'middle';
        ctx.fillStyle = cor;
        ctx.fillText(conteudo, x, y);
    }

    function desenharGato(ctx, x) {
        const emPe = !(abaixar && noChao() && estado === 'jogo');
        const pernas = estado === 'jogo' && !noChao() ? sprites.pernasSalto : sprites.pernas[estado === 'jogo' ? gato.quadro : 0];
        const yPernas = gato.y - pernas.altura;
        ctx.drawImage(pernas.imagem, Math.round(x - pernas.margem), Math.round(yPernas - pernas.margem));
        const corpo = sprites.corpo;
        const alturaCorpo = emPe ? corpo.altura : Math.round(corpo.altura * 0.55);
        // Abaixado: o corpo fica achatado (mesmo desenho, menos alto)
        ctx.drawImage(corpo.imagem, 0, 0, corpo.imagem.width, corpo.imagem.height,
            Math.round(x - corpo.margem), Math.round(yPernas - alturaCorpo - corpo.margem * (alturaCorpo / corpo.altura)),
            corpo.imagem.width, Math.round(corpo.imagem.height * (alturaCorpo / corpo.altura)));
    }

    function desenhar(ctx, cena, dt, tempo) {
        atualizar(cena, dt);
        const { largura, altura } = cena;
        ctx.clearRect(0, 0, largura, altura);

        const andar = estado === 'jogo' ? velocidade * dt : p * 8 * dt;

        for (const e of estrelas) {
            e.x -= andar * e.v;
            if (e.x < 0) e.x += largura;
            ctx.fillStyle = `rgba(203,213,225,${0.2 + 0.4 * Math.abs(Math.sin(tempo + e.fase))})`;
            ctx.fillRect(e.x, e.y, 1.5, 1.5);
        }

        ctx.fillStyle = rgba('#4d8dff', 0.7);
        ctx.fillRect(0, chao, largura, 2);
        ctx.fillStyle = rgba('#4d8dff', 0.3);
        for (const t of tracos) {
            t.x -= andar;
            if (t.x + t.l < 0) t.x += largura + t.l;
            ctx.fillRect(t.x, t.y, t.l, 1.5);
        }

        for (const o of obstaculos) {
            const s = sprites[o.tipo];
            const y = o.y ?? chao - s.altura;
            ctx.drawImage(s.imagem, Math.round(o.x - s.margem), Math.round(y - s.margem));
            if (o.duplo) ctx.drawImage(s.imagem, Math.round(o.x + s.largura + p - s.margem), Math.round(y - s.margem));
        }

        desenharGato(ctx, largura * 0.12);

        const hud = `PONTOS ${String(pontos()).padStart(5, '0')}   RECORDE ${String(recorde).padStart(5, '0')}${progressivo ? `   NÍVEL ${nivel}` : ''}`;
        texto(ctx, hud, largura - p * 4, p * 6, p * 3, 'rgba(203,213,225,0.8)', 'right');

        if (estado === 'espera') {
            texto(ctx, 'GATO CORREDOR', largura / 2, altura * 0.28, p * 6, '#ffffff');
            texto(ctx, 'Espaço / ↑ para saltar  ·  ↓ para abaixar', largura / 2, altura * 0.28 + p * 9, p * 3.2, 'rgba(203,213,225,0.85)');
            texto(ctx, 'Carrega numa tecla ou clica para começar', largura / 2, altura * 0.28 + p * 15, p * 2.8, 'rgba(203,213,225,0.6)');
        } else if (estado === 'fim') {
            texto(ctx, 'FIM DE JOGO', largura / 2, altura * 0.3, p * 6, '#ff3ec9');
            texto(ctx, `${pontos()} pontos · Espaço ou clique para recomeçar`, largura / 2, altura * 0.3 + p * 9, p * 3.2, 'rgba(203,213,225,0.85)');
        }
        if (avisoNivel > 0) {
            texto(ctx, `NÍVEL ${nivel}`, largura / 2, altura * 0.42, p * 7, `rgba(255,213,79,${Math.min(1, avisoNivel)})`);
        }
    }

    // ---------- Controlos ----------
    const aoCarregar = (evento) => {
        evento.preventDefault();
        elemento.focus({ preventScroll: true });
        const caixa = elemento.getBoundingClientRect();
        if (estado === 'jogo' && evento.clientY - caixa.top > caixa.height * 0.6) {
            abaixar = true; // toque na parte de baixo: abaixar
        } else {
            saltar();
        }
    };
    const aoLargar = () => (abaixar = false);
    const aoTeclar = (evento) => {
        if (!teclaParaJogo(evento, elemento)) return;
        if (['Space', 'ArrowUp', 'KeyW'].includes(evento.code)) {
            evento.preventDefault(); // não faz scroll nem "carrega" no botão com foco
            if (!evento.repeat) saltar();
        } else if (['ArrowDown', 'KeyS'].includes(evento.code)) {
            evento.preventDefault();
            if (estado === 'jogo') abaixar = true;
        }
    };
    const aoSoltarTecla = (evento) => {
        if (['ArrowDown', 'KeyS'].includes(evento.code)) abaixar = false;
    };

    elemento.tabIndex = 0;
    elemento.setAttribute('role', 'application');
    elemento.setAttribute('aria-label', 'Jogo Gato corredor: Espaço ou seta para cima salta, seta para baixo abaixa');
    elemento.addEventListener('pointerdown', aoCarregar);
    window.addEventListener('pointerup', aoLargar);
    window.addEventListener('keydown', aoTeclar);
    window.addEventListener('keyup', aoSoltarTecla);

    const destruirCena = criarCena(elemento, { iniciar, desenhar });

    return () => {
        pararMusica?.();
        elemento.removeEventListener('pointerdown', aoCarregar);
        window.removeEventListener('pointerup', aoLargar);
        window.removeEventListener('keydown', aoTeclar);
        window.removeEventListener('keyup', aoSoltarTecla);
        destruirCena();
    };
}
