/**
 * Cena "sono" (cabeçalho da zona de descanso): o gato do GameCat a dormir
 * enroscado numa almofada, a respirar devagar, com "Z" a subir, estrelas a
 * cintilar e uma lua. Passar o rato por cima faz-lhe mexer a orelha.
 *
 * Decorativa: o mesmo estilo em píxeis do "Gato corredor".
 */
import { aleatorio, criarCena, rgba } from './base.js';

// Gato enroscado, de perfil. '#' corpo, 'o' orelha por dentro, '-' olho
// fechado, 'p' nariz, 't' cauda (mais clara), 'a' almofada, 'b' borla.
const GATO = [
    '..#...#...............',
    '..##.##...............',
    '.#o###o#..#######.....',
    '.#######.##########...',
    '.#-##-###############.',
    '.###p################.',
    '..##################..',
    '..ttttttttttttt####...',
    '.ttt...........ttt....',
];
const LETRA_Z = ['#####', '...#.', '..#..', '.#...', '#####'];
const ORELHA_MEXIDA = ['..#....................', '..##..#................'];

const ALMOFADA = [
    'b.aaaaaaaaaaaaaaaaaaaaaaa.b',
    '.aaaaaaaaaaaaaaaaaaaaaaaaa.',
    'aaaaaaaaaaaaaaaaaaaaaaaaaaa',
    '.aaaaaaaaaaaaaaaaaaaaaaaaa.',
    'b..aaaaaaaaaaaaaaaaaaaaa..b',
];

const CORES = { '#': '#22d3ee', o: '#ff7eb6', '-': '#0b1026', p: '#ff7eb6', t: '#67e8f9', a: '#6d4bd8', b: '#ffd54f' };

function pintar(ctx, mapa, x, y, p, alfa = 1) {
    mapa.forEach((linha, ly) => {
        for (let lx = 0; lx < linha.length; lx++) {
            const ch = linha[lx];
            if (ch === '.') continue;
            ctx.fillStyle = rgba(CORES[ch], alfa);
            ctx.fillRect(Math.round(x + lx * p), Math.round(y + ly * p), Math.ceil(p), Math.ceil(p));
        }
    });
}

export default function montar(elemento) {
    let estrelas = [];
    let zzz = [];
    let proximoZ = 0.4;
    let orelha = 0; // segundos com a orelha mexida
    let p = 6; // tamanho do "píxel"

    function iniciar(cena) {
        p = Math.max(4, Math.min(8, Math.round(cena.altura / 30)));
        estrelas = Array.from({ length: Math.round(cena.largura / 14) }, () => ({
            x: aleatorio(0, cena.largura),
            y: aleatorio(0, cena.altura * 0.75),
            r: aleatorio(0.5, 1.6),
            fase: aleatorio(0, Math.PI * 2),
            vel: aleatorio(0.8, 2.4),
        }));
    }

    function desenhar(ctx, cena, dt, tempo) {
        const { largura, altura } = cena;
        ctx.clearRect(0, 0, largura, altura);

        // Estrelas
        for (const e of estrelas) {
            const a = 0.25 + 0.75 * Math.max(0, Math.sin(tempo * e.vel + e.fase));
            ctx.fillStyle = `rgba(226,232,255,${a * 0.8})`;
            ctx.fillRect(e.x, e.y, e.r * 1.4, e.r * 1.4);
        }

        // Lua em quarto crescente, com halo
        const lx = largura * 0.82;
        const ly = altura * 0.24;
        const lr = p * 3.2;
        const halo = ctx.createRadialGradient(lx, ly, lr * 0.5, lx, ly, lr * 4);
        halo.addColorStop(0, 'rgba(255,213,79,0.18)');
        halo.addColorStop(1, 'rgba(255,213,79,0)');
        ctx.fillStyle = halo;
        ctx.fillRect(lx - lr * 4, ly - lr * 4, lr * 8, lr * 8);
        ctx.save();
        ctx.beginPath();
        ctx.arc(lx, ly, lr, 0, Math.PI * 2);
        ctx.clip();
        ctx.fillStyle = '#ffe082';
        ctx.fillRect(lx - lr, ly - lr, lr * 2, lr * 2);
        ctx.globalCompositeOperation = 'destination-out';
        ctx.beginPath();
        ctx.arc(lx + lr * 0.55, ly - lr * 0.3, lr * 0.95, 0, Math.PI * 2);
        ctx.fill();
        ctx.restore();

        // Almofada e gato (em baixo, à direita do centro)
        const largGato = GATO[0].length * p;
        const gx = Math.min(largura - largGato - p * 4, largura * 0.55);
        const base = altura - p * 3;
        const ay = base - ALMOFADA.length * p;
        pintar(ctx, ALMOFADA, gx - p * 3, ay, p);

        // Respiração: o corpo sobe e desce um píxel, devagar
        const respira = Math.sin(tempo * 1.6) > 0 ? 0 : 1;
        const gy = ay - GATO.length * p + p * 2 + respira * (p / 2);
        ctx.save();
        ctx.shadowColor = '#22d3ee';
        ctx.shadowBlur = 14;
        const mapa = orelha > 0 ? [...ORELHA_MEXIDA, ...GATO.slice(2)] : GATO;
        pintar(ctx, mapa, gx, gy, p);
        ctx.restore();
        orelha = Math.max(0, orelha - dt);

        // Z a subir e a desaparecer
        proximoZ -= dt;
        if (proximoZ <= 0) {
            zzz.push({ x: gx + p * 2, y: gy - p * 3, t: 0, tam: aleatorio(1.6, 2.6) });
            proximoZ = 1.3;
        }
        zzz = zzz.filter((z) => z.t < 3);
        for (const z of zzz) {
            z.t += dt;
            const pz = (p / 2) * z.tam * (0.6 + z.t * 0.25); // cresce ao subir
            const x = z.x - z.t * p * 3 + Math.sin(z.t * 2.5) * p;
            const y = z.y - z.t * p * 4;
            const alfa = Math.max(0, 1 - z.t / 3);
            LETRA_Z.forEach((linha, ly) => {
                for (let lx = 0; lx < linha.length; lx++) {
                    if (linha[lx] !== '#') continue;
                    ctx.fillStyle = `rgba(167,139,250,${alfa})`;
                    ctx.fillRect(x + lx * pz, y + ly * pz, Math.ceil(pz), Math.ceil(pz));
                }
            });
        }
    }

    // Rato perto do gato: mexe a orelha (o cabeçalho inteiro ouve)
    const zona = elemento.closest('.page-header') || elemento.parentElement;
    let ultimo = 0;
    const aoMover = () => {
        const agora = performance.now();
        if (agora - ultimo > 2500) {
            ultimo = agora;
            orelha = 0.35;
        }
    };
    zona?.addEventListener('pointerenter', aoMover);
    const destruirCena = criarCena(elemento, { iniciar, desenhar });

    return () => {
        zona?.removeEventListener('pointerenter', aoMover);
        destruirCena();
    };
}
