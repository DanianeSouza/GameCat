/**
 * Cena "arcade" (catálogo de jogos): um mini jogo de naves em pixel art
 * que se joga sozinho, em modo demonstração, atrás do título da página.
 *
 *  - Três filas de inimigos (gatos, drones e bolhas) marcham de um lado
 *    para o outro e descem um pouco a cada volta.
 *  - A nave do jogador é controlada por um "piloto automático": persegue
 *    o inimigo mais baixo, dispara quando está alinhada e desvia-se das bombas.
 *  - Explosões em partículas, pontuação, recorde e níveis cada vez mais rápidos.
 *
 * Tudo é desenhado num <canvas> 2D (sem WebGL). Os sprites são pré-desenhados
 * uma vez em canvases pequenos, por isso cada frame custa muito pouco.
 */
import { aleatorio, criarCena, rgba } from './base.js';

// ---------- Sprites (8 colunas; '#' = píxel aceso) ----------

const SPRITES = {
    gato: [
        ['#......#', '##....##', '########', '#.#..#.#', '########', '.#.##.#.'],
        ['#......#', '##....##', '########', '#.#..#.#', '########', '#..##..#'],
    ],
    drone: [
        ['...##...', '..####..', '.##..##.', '########', '..#..#..', '.#....#.'],
        ['...##...', '..####..', '.##..##.', '########', '.#.##.#.', '#......#'],
    ],
    bolha: [
        ['..####..', '.######.', '##.##.##', '########', '#.#..#.#', '........'],
        ['..####..', '.######.', '##.##.##', '########', '.#.##.#.', '#......#'],
    ],
    nave: [['...##...', '..####..', '.######.', '########', '##.##.##']],
};

const PONTOS = { gato: 30, drone: 20, bolha: 10 };

/** Desenha um sprite num canvas pequeno, já com brilho, para reutilizar. */
function preparar(linhas, p, cor) {
    const margem = p * 2;
    const c = document.createElement('canvas');
    c.width = linhas[0].length * p + margem * 2;
    c.height = linhas.length * p + margem * 2;
    const g = c.getContext('2d');
    g.shadowColor = cor;
    g.shadowBlur = p * 1.6;
    g.fillStyle = cor;
    linhas.forEach((linha, y) => {
        [...linha].forEach((ch, x) => {
            if (ch === '#') g.fillRect(margem + x * p, margem + y * p, p, p);
        });
    });
    return { imagem: c, margem };
}

export default function montar(elemento, props = {}) {
    const cores = {
        gato: props.corGato || '#ff3ec9',
        drone: props.corDrone || '#a78bfa',
        bolha: props.corBolha || '#4d8dff',
        nave: props.corNave || '#22d3ee',
        tiro: props.corTiro || '#ffd54f',
        bomba: props.corBomba || '#ff3ec9',
    };

    let p = 4; // tamanho de um "píxel" do jogo, em píxeis CSS
    let sprites = {};
    let estrelas = [];
    let inimigos = [];
    let formacao = null;
    let nave = null;
    let tiros = [];
    let bombas = [];
    let particulas = [];
    let textos = [];
    let pontos = 0;
    let recorde = 0;
    let nivel = 1;
    let avisoNivel = 0;
    let proximaBomba = 1.5;
    let zona = { x0: 0, x1: 0 };

    function novaFormacao(cena) {
        const colunas = Math.max(4, Math.min(8, Math.floor((zona.x1 - zona.x0) / (p * 13)) - 1));
        const tipos = ['gato', 'drone', 'bolha'];
        inimigos = [];
        tipos.forEach((tipo, linha) => {
            for (let coluna = 0; coluna < colunas; coluna++) {
                inimigos.push({ tipo, linha, coluna, vivo: true });
            }
        });
        formacao = {
            x: zona.x0 + p * 2,
            y: cena.altura * 0.16,
            colunas,
            passoX: p * 12,
            passoY: p * 9,
            direcao: 1,
            velocidade: p * (5 + nivel * 1.5),
            quadro: 0,
            relogio: 0,
        };
    }

    function posicao(inimigo) {
        return {
            x: formacao.x + inimigo.coluna * formacao.passoX,
            y: formacao.y + inimigo.linha * formacao.passoY,
            l: 8 * p,
            a: 6 * p,
        };
    }

    function explodir(x, y, cor, quantas) {
        for (let i = 0; i < quantas; i++) {
            const angulo = aleatorio(0, Math.PI * 2);
            const v = aleatorio(30, 140);
            particulas.push({ x, y, vx: Math.cos(angulo) * v, vy: Math.sin(angulo) * v, vida: aleatorio(0.4, 0.9), cor });
        }
    }

    function iniciar(cena) {
        p = Math.max(3, Math.min(5, Math.round(cena.altura / 55)));
        zona = { x0: cena.largura * 0.3, x1: cena.largura - p * 4 };

        sprites = {};
        for (const [nome, quadros] of Object.entries(SPRITES)) {
            sprites[nome] = quadros.map((q) => preparar(q, p, cores[nome]));
        }

        estrelas = Array.from({ length: Math.round(cena.largura * cena.altura / 2600) }, () => ({
            x: aleatorio(0, cena.largura),
            y: aleatorio(0, cena.altura),
            v: aleatorio(4, 16),
            fase: aleatorio(0, Math.PI * 2),
        }));

        nave = { x: (zona.x0 + zona.x1) / 2, y: cena.altura - p * 9, morta: 0, recarga: 0 };
        tiros = [];
        bombas = [];
        particulas = [];
        novaFormacao(cena);
    }

    function pilotoAutomatico(dt) {
        const vivos = inimigos.filter((i) => i.vivo);
        if (!vivos.length) return;

        // Alvo: o inimigo vivo mais baixo e mais perto da nave
        let alvo = vivos[0];
        let melhor = Infinity;
        for (const i of vivos) {
            const pos = posicao(i);
            const custo = Math.abs(pos.x + pos.l / 2 - nave.x) - i.linha * p * 6;
            if (custo < melhor) {
                melhor = custo;
                alvo = i;
            }
        }
        const posAlvo = posicao(alvo);
        // Aponta um pouco à frente, porque a formação está a andar
        let destino = posAlvo.x + posAlvo.l / 2 + formacao.direcao * formacao.velocidade * 0.25;

        // Desvia-se de bombas que vêm direitas a ela
        for (const b of bombas) {
            if (b.y > nave.y - p * 30 && Math.abs(b.x - nave.x) < p * 6) {
                destino = nave.x + (b.x > nave.x ? -p * 14 : p * 14);
            }
        }

        destino = Math.max(zona.x0 + p * 4, Math.min(zona.x1 - p * 4, destino));
        const passo = p * 30 * dt;
        nave.x += Math.max(-passo, Math.min(passo, destino - nave.x));

        nave.recarga -= dt;
        if (nave.recarga <= 0 && Math.abs(destino - nave.x) < p * 3 && tiros.length < 2) {
            tiros.push({ x: nave.x, y: nave.y - p });
            nave.recarga = 0.28;
        }
    }

    function atualizar(cena, dt) {
        // Formação: anda, e ao bater numa ponta inverte e desce
        formacao.relogio += dt;
        if (formacao.relogio > 0.45) {
            formacao.relogio = 0;
            formacao.quadro ^= 1;
        }
        const vivos = inimigos.filter((i) => i.vivo);
        if (vivos.length) {
            const colunasVivas = vivos.map((i) => i.coluna);
            const esquerda = formacao.x + Math.min(...colunasVivas) * formacao.passoX;
            const direita = formacao.x + Math.max(...colunasVivas) * formacao.passoX + 8 * p;
            const ritmo = 1 + (1 - vivos.length / inimigos.length) * 1.4; // acelera quando sobram poucos
            formacao.x += formacao.direcao * formacao.velocidade * ritmo * dt;
            if ((formacao.direcao > 0 && direita > zona.x1) || (formacao.direcao < 0 && esquerda < zona.x0)) {
                formacao.direcao *= -1;
                formacao.y += p * 2;
            }
            const fundo = formacao.y + Math.max(...vivos.map((i) => i.linha)) * formacao.passoY + 6 * p;
            if (fundo > nave.y - p * 6) formacao.y = cena.altura * 0.12; // nunca chega à nave: volta ao topo
        } else if (avisoNivel <= 0) {
            nivel += 1;
            avisoNivel = 1.6;
        }

        if (avisoNivel > 0) {
            avisoNivel -= dt;
            if (avisoNivel <= 0) novaFormacao(cena);
        }

        // Nave
        if (nave.morta > 0) {
            nave.morta -= dt;
        } else {
            pilotoAutomatico(dt);
        }

        // Tiros da nave
        for (const t of tiros) {
            t.y -= p * 70 * dt;
            for (const i of inimigos) {
                if (!i.vivo) continue;
                const pos = posicao(i);
                if (t.x > pos.x && t.x < pos.x + pos.l && t.y > pos.y && t.y < pos.y + pos.a) {
                    i.vivo = false;
                    t.y = -100;
                    pontos += PONTOS[i.tipo];
                    recorde = Math.max(recorde, pontos);
                    explodir(pos.x + pos.l / 2, pos.y + pos.a / 2, cores[i.tipo], 14);
                    textos.push({ x: pos.x + pos.l / 2, y: pos.y, texto: `+${PONTOS[i.tipo]}`, vida: 0.8 });
                    break;
                }
            }
        }
        tiros = tiros.filter((t) => t.y > -10);

        // Bombas dos inimigos (caem de quem está mais em baixo numa coluna)
        proximaBomba -= dt;
        if (proximaBomba <= 0 && vivos.length && avisoNivel <= 0) {
            const porColuna = {};
            vivos.forEach((i) => {
                if (!porColuna[i.coluna] || porColuna[i.coluna].linha < i.linha) porColuna[i.coluna] = i;
            });
            const lista = Object.values(porColuna);
            const quem = lista[Math.floor(Math.random() * lista.length)];
            const pos = posicao(quem);
            bombas.push({ x: pos.x + pos.l / 2, y: pos.y + pos.a, fase: 0 });
            proximaBomba = aleatorio(0.9, 2) / (1 + nivel * 0.1);
        }
        for (const b of bombas) {
            b.y += p * 22 * dt;
            b.fase += dt * 12;
            if (nave.morta <= 0 && Math.abs(b.x - nave.x) < p * 4 && b.y > nave.y && b.y < nave.y + p * 5) {
                b.y = cena.altura + 50;
                explodir(nave.x, nave.y + p * 2, cores.nave, 26);
                nave.morta = 1.4;
                pontos = 0; // perdeu: volta a zero, o recorde fica
            }
        }
        bombas = bombas.filter((b) => b.y < cena.altura + 10);

        // Partículas e textos
        for (const q of particulas) {
            q.x += q.vx * dt;
            q.y += q.vy * dt;
            q.vx *= 0.96;
            q.vy *= 0.96;
            q.vida -= dt;
        }
        particulas = particulas.filter((q) => q.vida > 0);
        for (const t of textos) {
            t.y -= 20 * dt;
            t.vida -= dt;
        }
        textos = textos.filter((t) => t.vida > 0);
    }

    function desenhar(ctx, cena, dt, tempo) {
        atualizar(cena, dt);
        ctx.clearRect(0, 0, cena.largura, cena.altura);

        // Estrelas a cair devagar
        for (const e of estrelas) {
            e.y += e.v * dt;
            if (e.y > cena.altura) {
                e.y = 0;
                e.x = aleatorio(0, cena.largura);
            }
            ctx.fillStyle = `rgba(203,213,225,${0.25 + 0.35 * Math.abs(Math.sin(tempo * 1.5 + e.fase))})`;
            ctx.fillRect(Math.round(e.x), Math.round(e.y), 1.5, 1.5);
        }

        // Inimigos
        for (const i of inimigos) {
            if (!i.vivo) continue;
            const pos = posicao(i);
            const s = sprites[i.tipo][formacao.quadro];
            ctx.drawImage(s.imagem, Math.round(pos.x - s.margem), Math.round(pos.y - s.margem));
        }

        // Tiros (linha amarela com rasto) e bombas (ziguezague magenta)
        ctx.fillStyle = cores.tiro;
        for (const t of tiros) {
            ctx.fillStyle = rgba(cores.tiro, 0.25);
            ctx.fillRect(t.x - p / 2, t.y, p, p * 5);
            ctx.fillStyle = cores.tiro;
            ctx.fillRect(t.x - p / 2, t.y, p, p * 2.5);
        }
        ctx.fillStyle = cores.bomba;
        for (const b of bombas) {
            const desvio = Math.sin(b.fase) * p * 0.8;
            ctx.fillRect(b.x - p / 2 + desvio, b.y, p, p);
            ctx.fillRect(b.x - p / 2 - desvio, b.y + p, p, p);
            ctx.fillRect(b.x - p / 2 + desvio, b.y + p * 2, p, p);
        }

        // Nave (pisca ao renascer)
        if (nave.morta <= 0 || (nave.morta < 0.6 && Math.floor(tempo * 10) % 2)) {
            const s = sprites.nave[0];
            ctx.drawImage(s.imagem, Math.round(nave.x - 4 * p - s.margem), Math.round(nave.y - s.margem));
        }

        // Explosões
        for (const q of particulas) {
            ctx.fillStyle = rgba(q.cor, Math.min(1, q.vida * 1.6));
            ctx.fillRect(q.x, q.y, p * 0.8, p * 0.8);
        }

        // Chão e HUD
        ctx.fillStyle = rgba(cores.nave, 0.25);
        ctx.fillRect(zona.x0, nave.y + p * 7, zona.x1 - zona.x0, 1);

        ctx.font = `700 ${Math.round(p * 2.6)}px "Pixelify Sans Variable", ui-monospace, monospace`;
        ctx.textBaseline = 'top';
        ctx.textAlign = 'right';
        ctx.fillStyle = 'rgba(203,213,225,0.75)';
        ctx.fillText(`PONTOS ${String(pontos).padStart(5, '0')}   RECORDE ${String(recorde).padStart(5, '0')}`, zona.x1, p * 3);

        ctx.textAlign = 'center';
        for (const t of textos) {
            ctx.fillStyle = `rgba(255,213,79,${Math.min(1, t.vida * 2)})`;
            ctx.fillText(t.texto, t.x, t.y);
        }

        if (avisoNivel > 0) {
            ctx.font = `700 ${Math.round(p * 5)}px "Pixelify Sans Variable", ui-monospace, monospace`;
            ctx.fillStyle = `rgba(255,255,255,${Math.min(1, avisoNivel)})`;
            ctx.textBaseline = 'middle';
            ctx.fillText(`NÍVEL ${nivel}`, (zona.x0 + zona.x1) / 2, cena.altura * 0.42);
        }
    }

    return criarCena(elemento, { iniciar, desenhar });
}
