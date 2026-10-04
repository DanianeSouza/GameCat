/**
 * "Pong neon" (zona de descanso): duelo para 2 pessoas no mesmo teclado,
 * ou contra o computador. Ganha quem chegar primeiro a 7 pontos.
 *
 *  - Jogador 1 (esquerda, magenta): W / S
 *  - Jogador 2 (direita, azul): ↑ / ↓  (ou o computador)
 *  - No ecrã inicial: 1 = contra o computador, 2 = dois jogadores
 *    (ou clicar no lado da opção). Espaço serve a bola.
 *  - Em ecrã tátil, arrastar o dedo em cada metade mexe a raquete desse lado.
 *
 * A bola acelera a cada toque e o ângulo depende de onde bate na raquete.
 */
import { aleatorio, criarCena, teclaParaJogo, tornarInterativo } from './base.js';
import { efeito, musica } from './som.js';

const VITORIA = 7;

export default function montar(elemento) {
    let estado = 'menu'; // menu | servir | jogo | fim
    let modo = 2; // 1 = contra o computador, 2 = dois jogadores
    let cena = { largura: 1, altura: 1 };
    let raquetes = [];
    let bola = {};
    let rasto = [];
    let placar = [0, 0];
    let servidor = 0;
    let vencedor = null;
    const teclas = new Set();
    const toques = new Map(); // pointerId → lado
    let pararMusica = null;

    const alturaRaquete = () => cena.altura * 0.18;

    function novoJogo(m) {
        modo = m;
        placar = [0, 0];
        servidor = Math.random() < 0.5 ? 0 : 1;
        vencedor = null;
        prepararServico();
        pararMusica?.();
        pararMusica = musica('pong');
    }

    function prepararServico() {
        estado = 'servir';
        bola = { x: cena.largura / 2, y: cena.altura / 2, vx: 0, vy: 0, r: Math.max(6, cena.altura * 0.016) };
        rasto = [];
    }

    function servir() {
        const velocidade = cena.largura * 0.45;
        const angulo = aleatorio(-0.5, 0.5);
        const direcao = servidor === 0 ? 1 : -1;
        bola.vx = Math.cos(angulo) * velocidade * direcao;
        bola.vy = Math.sin(angulo) * velocidade;
        estado = 'jogo';
        efeito('bola');
    }

    function iniciar(c) {
        cena = c;
        const h = alturaRaquete();
        raquetes = [
            { x: c.largura * 0.04, y: c.altura / 2 - h / 2, cor: '#ff3ec9' },
            { x: c.largura * 0.96 - 12, y: c.altura / 2 - h / 2, cor: '#4d8dff' },
        ];
        if (estado !== 'menu') prepararServico();
    }

    function moverRaquetes(dt) {
        const h = alturaRaquete();
        const v = cena.altura * 1.3 * dt;
        const [r1, r2] = raquetes;
        if (teclas.has('KeyW')) r1.y -= v;
        if (teclas.has('KeyS')) r1.y += v;
        if (modo === 2) {
            if (teclas.has('ArrowUp')) r2.y -= v;
            if (teclas.has('ArrowDown')) r2.y += v;
        } else {
            // Computador: segue a bola, com algum atraso para ser possível ganhar
            const alvo = (bola.vx > 0 ? bola.y : cena.altura / 2) - h / 2;
            r2.y += Math.max(-v * 0.72, Math.min(v * 0.72, (alvo - r2.y) * 0.12));
        }
        raquetes.forEach((r) => (r.y = Math.max(0, Math.min(cena.altura - h, r.y))));
    }

    function atualizar(dt) {
        if (estado === 'menu' || estado === 'fim') return;
        moverRaquetes(dt);
        if (estado !== 'jogo') return;

        bola.x += bola.vx * dt;
        bola.y += bola.vy * dt;
        rasto.push({ x: bola.x, y: bola.y });
        if (rasto.length > 14) rasto.shift();

        if (bola.y < bola.r || bola.y > cena.altura - bola.r) {
            bola.vy *= -1;
            bola.y = Math.max(bola.r, Math.min(cena.altura - bola.r, bola.y));
            efeito('bola');
        }

        const h = alturaRaquete();
        raquetes.forEach((r, i) => {
            const dentroX = i === 0 ? bola.x - bola.r < r.x + 12 && bola.x > r.x : bola.x + bola.r > r.x && bola.x < r.x + 12;
            const indo = i === 0 ? bola.vx < 0 : bola.vx > 0;
            if (dentroX && indo && bola.y > r.y - bola.r && bola.y < r.y + h + bola.r) {
                const impacto = (bola.y - (r.y + h / 2)) / (h / 2); // -1 (topo) a 1 (fundo)
                const velocidade = Math.min(Math.hypot(bola.vx, bola.vy) * 1.07, cena.largura * 1.6);
                const angulo = impacto * 0.95;
                bola.vx = Math.cos(angulo) * velocidade * (i === 0 ? 1 : -1);
                bola.vy = Math.sin(angulo) * velocidade;
                efeito('bola');
            }
        });

        if (bola.x < -bola.r * 2 || bola.x > cena.largura + bola.r * 2) {
            const marcou = bola.x < 0 ? 1 : 0;
            placar[marcou]++;
            servidor = marcou === 0 ? 1 : 0; // serve quem sofreu
            efeito('golo');
            if (placar[marcou] >= VITORIA) {
                vencedor = marcou;
                estado = 'fim';
                pararMusica?.();
                pararMusica = null;
                efeito('fim');
            } else {
                prepararServico();
            }
        }
    }

    function texto(ctx, conteudo, x, y, tamanho, cor) {
        ctx.font = `700 ${tamanho}px "Pixelify Sans Variable", sans-serif`;
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillStyle = cor;
        ctx.fillText(conteudo, x, y);
    }

    function desenhar(ctx, c, dt) {
        cena = c;
        atualizar(dt);
        const { largura, altura } = c;
        ctx.clearRect(0, 0, largura, altura);

        // Linha do meio
        ctx.fillStyle = 'rgba(148,163,184,0.25)';
        for (let y = 8; y < altura; y += 24) ctx.fillRect(largura / 2 - 1.5, y, 3, 12);

        // Placar
        texto(ctx, String(placar[0]), largura * 0.4, 46, 48, 'rgba(255,62,201,0.85)');
        texto(ctx, String(placar[1]), largura * 0.6, 46, 48, 'rgba(77,141,255,0.85)');

        // Raquetes
        const h = alturaRaquete();
        raquetes.forEach((r) => {
            ctx.shadowColor = r.cor;
            ctx.shadowBlur = 16;
            ctx.fillStyle = r.cor;
            ctx.beginPath();
            ctx.roundRect(r.x, r.y, 12, h, 6);
            ctx.fill();
        });
        ctx.shadowBlur = 0;

        // Bola e rasto
        if (estado === 'jogo' || estado === 'servir') {
            rasto.forEach((pt, i) => {
                ctx.fillStyle = `rgba(255,213,79,${(i / rasto.length) * 0.35})`;
                ctx.beginPath();
                ctx.arc(pt.x, pt.y, bola.r * (i / rasto.length), 0, Math.PI * 2);
                ctx.fill();
            });
            ctx.shadowColor = '#ffd54f';
            ctx.shadowBlur = 18;
            ctx.fillStyle = '#ffd54f';
            ctx.beginPath();
            ctx.arc(bola.x, bola.y, bola.r, 0, Math.PI * 2);
            ctx.fill();
            ctx.shadowBlur = 0;
        }

        if (estado === 'menu') {
            ctx.fillStyle = 'rgba(7,11,29,0.7)';
            ctx.fillRect(0, 0, largura, altura);
            texto(ctx, 'PONG NEON', largura / 2, altura * 0.24, 46, '#ffffff');
            texto(ctx, 'Primeiro a 7 pontos ganha', largura / 2, altura * 0.24 + 40, 15, 'rgba(203,213,225,0.85)');
            [[1, 'CONTRA O COMPUTADOR', 'tu: W / S'], [2, 'DOIS JOGADORES', 'W / S  contra  ↑ / ↓']].forEach(([n, titulo, ajuda], i) => {
                const x = largura * (i === 0 ? 0.3 : 0.7);
                ctx.strokeStyle = i === 0 ? '#ff3ec9' : '#4d8dff';
                ctx.lineWidth = 2;
                ctx.beginPath();
                ctx.roundRect(x - 140, altura * 0.5, 280, 110, 16);
                ctx.stroke();
                texto(ctx, `${n}`, x, altura * 0.5 + 28, 28, '#ffffff');
                texto(ctx, titulo, x, altura * 0.5 + 62, 15, '#ffffff');
                texto(ctx, ajuda, x, altura * 0.5 + 88, 13, 'rgba(203,213,225,0.75)');
            });
            texto(ctx, 'Carrega em 1 ou 2, ou clica numa opção', largura / 2, altura * 0.88, 13, 'rgba(203,213,225,0.6)');
        } else if (estado === 'servir') {
            texto(ctx, `Espaço (ou toque) para servir · serve ${servidor === 0 ? 'o jogador 1' : modo === 1 ? 'o computador' : 'o jogador 2'}`, largura / 2, altura - 28, 14, 'rgba(203,213,225,0.75)');
            if (modo === 1 && servidor === 1 && !c.servirAgendado) {
                c.servirAgendado = true;
                setTimeout(() => { c.servirAgendado = false; if (estado === 'servir') servir(); }, 900);
            }
        } else if (estado === 'fim') {
            ctx.fillStyle = 'rgba(7,11,29,0.7)';
            ctx.fillRect(0, 0, largura, altura);
            const nome = vencedor === 0 ? 'JOGADOR 1' : modo === 1 ? 'O COMPUTADOR' : 'JOGADOR 2';
            texto(ctx, `${nome} GANHOU!`, largura / 2, altura * 0.42, 40, vencedor === 0 ? '#ff3ec9' : '#4d8dff');
            texto(ctx, `${placar[0]} – ${placar[1]}`, largura / 2, altura * 0.42 + 44, 22, '#ffffff');
            texto(ctx, 'Espaço para a desforra · Esc para o menu', largura / 2, altura * 0.42 + 80, 13, 'rgba(203,213,225,0.7)');
        }
    }

    // ---------- Controlos ----------
    const CONTROLO = ['KeyW', 'KeyS', 'ArrowUp', 'ArrowDown', 'Space'];

    const aoTeclar = (evento) => {
        if (!teclaParaJogo(evento, elemento)) return;
        if (CONTROLO.includes(evento.code)) evento.preventDefault(); // as setas não fazem scroll à página
        teclas.add(evento.code);
        if (estado === 'menu' && (evento.key === '1' || evento.key === '2')) novoJogo(Number(evento.key));
        else if (evento.code === 'Space' && estado === 'servir') servir();
        else if (evento.code === 'Space' && estado === 'fim') novoJogo(modo);
        else if (evento.code === 'Escape' && estado !== 'menu') {
            estado = 'menu';
            pararMusica?.();
            pararMusica = null;
        }
    };
    const aoSoltar = (evento) => teclas.delete(evento.code);

    const posicao = (evento) => {
        const caixa = elemento.getBoundingClientRect();
        return [evento.clientX - caixa.left, evento.clientY - caixa.top];
    };
    const aoCarregar = (evento) => {
        elemento.focus({ preventScroll: true });
        const [x, y] = posicao(evento);
        if (estado === 'menu') return novoJogo(x < cena.largura / 2 ? 1 : 2);
        if (estado === 'fim') return novoJogo(modo);
        if (estado === 'servir') servir();
        toques.set(evento.pointerId, x < cena.largura / 2 ? 0 : 1);
        moverPorToque(evento.pointerId, y);
    };
    const moverPorToque = (id, y) => {
        const lado = toques.get(id);
        if (lado === undefined || (lado === 1 && modo === 1)) return;
        raquetes[lado].y = Math.max(0, Math.min(cena.altura - alturaRaquete(), y - alturaRaquete() / 2));
    };
    const aoMover = (evento) => {
        if (evento.pointerType !== 'mouse' || evento.buttons) moverPorToque(evento.pointerId, posicao(evento)[1]);
    };
    const aoLargar = (evento) => toques.delete(evento.pointerId);

    tornarInterativo(elemento, 'Jogo Pong neon para dois jogadores: W e S contra setas para cima e para baixo. 1 joga contra o computador, 2 joga a dois.');
    elemento.style.touchAction = 'none';
    window.addEventListener('keydown', aoTeclar);
    window.addEventListener('keyup', aoSoltar);
    elemento.addEventListener('pointerdown', aoCarregar);
    elemento.addEventListener('pointermove', aoMover);
    window.addEventListener('pointerup', aoLargar);
    const destruirCena = criarCena(elemento, { iniciar, desenhar });

    return () => {
        pararMusica?.();
        window.removeEventListener('keydown', aoTeclar);
        window.removeEventListener('keyup', aoSoltar);
        elemento.removeEventListener('pointerdown', aoCarregar);
        elemento.removeEventListener('pointermove', aoMover);
        window.removeEventListener('pointerup', aoLargar);
        destruirCena();
    };
}
