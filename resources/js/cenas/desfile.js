/**
 * Cena "desfile" (cabeçalho da página inicial): o gato do GameCat corre
 * sem parar numa pista de 8 bits. Pelo caminho aparecem blocos "?"; o gato
 * salta, bate com a cabeça e sai uma moeda (+1). Ao fundo há colinas em
 * degraus, estrelas a piscar e corações, estrelas, comandos e moedas a
 * flutuar para cima, que se afastam do rato.
 *
 * Decorativa (o texto do cabeçalho fica por cima, à esquerda). Com
 * "reduzir movimento" não é montada (ver animacoes.js).
 */
import { aleatorio, criarCena, rgba } from './base.js';

// Gato de perfil, igual ao do "Gato corredor". '#' corpo, 'e' olho, 'p' nariz.
const GATO = [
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

// Bloco "?": b = contorno, g = dourado, q = o ponto de interrogação
const BLOCO = [
    'bbbbbbbbbb',
    'bggggggggb',
    'bgggqqqggb',
    'bggqgggqgb',
    'bggggggqgb',
    'bgggggqggb',
    'bggggqgggb',
    'bggggggggb',
    'bggggqgggb',
    'bbbbbbbbbb',
];

// Objetos a flutuar ao fundo
const OBJETOS = {
    coracao: ['.##.##.', '#######', '#######', '.#####.', '..###..', '...#...'],
    estrela: ['..#..', '.###.', '#####', '.###.', '.#.#.'],
    comando: ['.########.', '##.####.##', '#...##.#.#', '##.####.##', '###....###'],
    moeda: ['.##.', '#..#', '#..#', '#..#', '.##.'],
};
const CORES_OBJETOS = { coracao: '#ff3ec9', estrela: '#ffd54f', comando: '#4d8dff', moeda: '#ffd54f' };

const COR_GATO = { '#': '#dfe6ff', e: '#070b1d', p: '#ff3ec9' };
const COR_BLOCO = { b: '#8a5a12', g: '#ffd54f', q: '#8a5a12' };
const COR_BLOCO_USADO = { b: '#3a2a12', g: '#7a5a2a', q: '#7a5a2a' };

/** Desenha um "sprite" (lista de linhas) com píxeis de tamanho s. */
function sprite(ctx, linhas, x, y, s, cores, alfa = 1) {
    ctx.globalAlpha = alfa;
    for (let j = 0; j < linhas.length; j++) {
        const linha = linhas[j];
        for (let i = 0; i < linha.length; i++) {
            const c = linha[i];
            if (c === '.') continue;
            ctx.fillStyle = typeof cores === 'string' ? cores : cores[c];
            ctx.fillRect(Math.round(x + i * s), Math.round(y + j * s), s, s);
        }
    }
    ctx.globalAlpha = 1;
}

export default function montar(elemento) {
    let s = 4; // tamanho de um "píxel" do desenho
    let chao = 0;
    let velocidade = 120; // px/s da pista
    let gravidade = 1800;
    let gato = { x: 0, y: 0, vy: 0, noChao: true, passo: 0 };
    let blocos = [];
    let moedas = [];
    let objetos = [];
    let estrelas = [];
    let colinas = [];
    let desvio = 0; // quanto a pista já andou (para o chão e as colinas)
    let proximoBloco = 1.2;
    let total = 0;
    const rato = { x: -9999, y: -9999 };

    function iniciar(cena) {
        const { largura, altura } = cena;
        s = Math.min(8, Math.max(4, Math.round(altura / 80))); // gato e blocos bem à vista
        chao = altura - s * 6;
        velocidade = s * 32;
        gravidade = s * 520;
        gato = { x: largura * 0.68, y: chao - GATO.length * s - 2 * s, vy: 0, noChao: true, passo: 0 };
        blocos = [];

        estrelas = Array.from({ length: Math.round((largura * altura) / 9000) }, () => ({
            x: aleatorio(0, largura), y: aleatorio(0, chao - s * 20), fase: aleatorio(0, Math.PI * 2), t: Math.random() < 0.2 ? 2 : 1,
        }));

        // Colinas em degraus (silhueta), em duas camadas
        colinas = [0, 1].map((camada) => {
            const degraus = [];
            for (let x = 0; x < largura + 400; x += s * 6) {
                const base = camada === 0 ? altura * 0.28 : altura * 0.16;
                degraus.push(Math.round((base + Math.sin(x / (camada ? 90 : 160)) * base * 0.4) / s) * s);
            }
            return degraus;
        });

        if (!objetos.length) {
            const tipos = Object.keys(OBJETOS);
            objetos = Array.from({ length: Math.max(12, Math.round(largura / 60)) }, () => ({
                tipo: tipos[Math.floor(Math.random() * tipos.length)],
                x: aleatorio(0, largura), y: aleatorio(0, altura), v: aleatorio(8, 22), fase: aleatorio(0, Math.PI * 2),
                alfa: aleatorio(0.4, 0.8), escala: Math.random() < 0.4 ? 2 : 1, dx: 0,
            }));
        }
    }

    function desenhar(ctx, cena, dt, tempo) {
        const { largura, altura } = cena;
        ctx.clearRect(0, 0, largura, altura);
        desvio += velocidade * dt;

        // Estrelas a piscar
        for (const e of estrelas) {
            ctx.fillStyle = rgba('#dfe6ff', 0.25 + 0.35 * (0.5 + 0.5 * Math.sin(tempo * 2 + e.fase)));
            ctx.fillRect(Math.round(e.x), Math.round(e.y), e.t * Math.max(2, s / 2), e.t * Math.max(2, s / 2));
        }

        // Colinas (mais lentas que a pista: parallax)
        colinas.forEach((degraus, camada) => {
            const passo = s * 6;
            const fator = camada === 0 ? 0.15 : 0.35;
            const deslocado = (desvio * fator) % passo;
            const inicio = Math.floor((desvio * fator) / passo);
            ctx.fillStyle = camada === 0 ? rgba('#1b2246', 0.8) : rgba('#2a3570', 0.85);
            for (let i = 0; i * passo - deslocado < largura + passo; i++) {
                const h = degraus[(inicio + i) % degraus.length];
                ctx.fillRect(Math.round(i * passo - deslocado), chao - h, passo, h);
            }
        });

        // Objetos a flutuar para cima (afastam-se do rato)
        for (const o of objetos) {
            o.y -= o.v * dt;
            const dx = o.x - rato.x;
            const dy = o.y - rato.y;
            const d = Math.hypot(dx, dy);
            if (d < 110 && d > 0) o.dx += (dx / d) * 160 * dt;
            o.dx *= 0.94;
            o.x += o.dx * dt * 8;
            if (o.y < -40) {
                o.y = altura + 20;
                o.x = aleatorio(0, largura);
            }
            const tamanho = Math.max(2, Math.round(s / 2)) * o.escala;
            sprite(ctx, OBJETOS[o.tipo], o.x + Math.sin(tempo + o.fase) * 6, o.y, tamanho, CORES_OBJETOS[o.tipo], o.alfa);
        }

        // Chão: linha clara e ladrilhos aos quadrados a correr
        ctx.fillStyle = rgba('#4d8dff', 0.7);
        ctx.fillRect(0, chao, largura, Math.max(2, s / 2));
        const ladrilho = s * 4;
        const desl = desvio % (ladrilho * 2);
        ctx.fillStyle = rgba('#4d8dff', 0.18);
        for (let x = -desl; x < largura; x += ladrilho * 2) {
            ctx.fillRect(Math.round(x), chao + s, ladrilho, s);
            ctx.fillRect(Math.round(x + ladrilho), chao + s * 3, ladrilho, s);
        }

        // Blocos "?" a aparecer pela direita
        proximoBloco -= dt;
        if (proximoBloco <= 0) {
            const alturaBloco = BLOCO.length * s;
            blocos.push({ x: largura + 20, y: chao - GATO.length * s - 2 * s - s * 15 - alturaBloco, usado: false, salto: 0 });
            proximoBloco = aleatorio(1.6, 3);
        }

        const larguraGato = GATO[0].length * s;
        const larguraBloco = BLOCO[0].length * s;
        const vSalto = Math.sqrt(2 * gravidade * s * 15);
        const tempoAteTopo = vSalto / gravidade;

        for (const b of blocos) {
            b.x -= velocidade * dt;
            // Salta a tempo de chegar ao topo debaixo do bloco
            const centroBloco = b.x + larguraBloco / 2;
            const centroGato = gato.x + larguraGato / 2;
            if (!b.usado && gato.noChao && centroBloco - centroGato > 0 && centroBloco - centroGato < velocidade * tempoAteTopo) {
                gato.vy = -vSalto;
                gato.noChao = false;
                b.alvo = true;
            }
            if (b.salto > 0) b.salto = Math.max(0, b.salto - dt * 6);
            const pulo = Math.sin(b.salto * Math.PI) * s * 2;
            sprite(ctx, BLOCO, b.x, b.y - pulo, s, b.usado ? COR_BLOCO_USADO : COR_BLOCO);
        }
        blocos = blocos.filter((b) => b.x > -larguraBloco - 10);

        // Gato: gravidade, bater no bloco por cima, aterrar
        if (!gato.noChao) {
            const antes = gato.vy;
            gato.vy += gravidade * dt;
            gato.y += gato.vy * dt;
            if (antes < 0 && gato.vy >= 0) {
                const b = blocos.find((x) => x.alvo && !x.usado);
                if (b) {
                    b.usado = true;
                    b.salto = 1;
                    total++;
                    moedas.push({ x: b.x + larguraBloco / 2, y: b.y, vida: 1 });
                }
            }
            const base = chao - GATO.length * s - 2 * s;
            if (gato.y >= base) {
                gato.y = base;
                gato.vy = 0;
                gato.noChao = true;
            }
        }
        gato.passo += dt * 10;
        const pernas = gato.noChao ? PERNAS[Math.floor(gato.passo) & 1] : PERNAS_SALTO;
        sprite(ctx, [...GATO, ...pernas], gato.x, gato.y, s, COR_GATO);

        // Moedas que saltam do bloco, com "+1"
        for (const m of moedas) {
            m.vida -= dt * 1.3;
            m.y -= dt * s * 30;
            const larguraMoeda = Math.max(1, Math.abs(Math.cos(tempo * 10)) * 4);
            ctx.globalAlpha = Math.max(0, m.vida);
            ctx.fillStyle = '#ffd54f';
            ctx.fillRect(Math.round(m.x - (larguraMoeda * s) / 2), Math.round(m.y), Math.round(larguraMoeda * s), s * 5);
            ctx.font = `600 ${s * 4}px "Pixelify Sans Variable", monospace`;
            ctx.fillStyle = '#ffd54f';
            ctx.fillText('+1', Math.round(m.x + s * 3), Math.round(m.y));
            ctx.globalAlpha = 1;
        }
        moedas = moedas.filter((m) => m.vida > 0);

        // Contador no canto, como nos jogos de arcada
        ctx.font = `600 ${Math.max(10, s * 3)}px "Pixelify Sans Variable", monospace`;
        ctx.textAlign = 'right';
        ctx.fillStyle = rgba('#dfe6ff', 0.55);
        ctx.fillText(`MOEDAS ${String(total).padStart(3, '0')}`, largura - s * 4, s * 6);
        ctx.textAlign = 'left';
    }

    const destruir = criarCena(elemento, { iniciar, desenhar });

    // O rato em qualquer ponto do cabeçalho afasta os objetos
    const zona = elemento.closest('.page-header, .heroi') || elemento.parentElement;
    const mover = (evento) => {
        const caixa = elemento.getBoundingClientRect();
        rato.x = evento.clientX - caixa.left;
        rato.y = evento.clientY - caixa.top;
    };
    const sair = () => {
        rato.x = -9999;
        rato.y = -9999;
    };
    zona.addEventListener('pointermove', mover);
    zona.addEventListener('pointerleave', sair);

    return () => {
        zona.removeEventListener('pointermove', mover);
        zona.removeEventListener('pointerleave', sair);
        destruir();
    };
}
