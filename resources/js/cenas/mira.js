/**
 * "Mira" (zona de descanso): treino de pontaria com 30 segundos.
 *
 *  - Clica nos alvos antes que desapareçam. Acertar no centro vale mais
 *    (até 100), e acertos seguidos multiplicam os pontos (combo até x5).
 *  - Falhar (clicar fora) tira 15 pontos e acaba com o combo.
 *  - Com o tempo os alvos ficam mais pequenos e mais rápidos.
 *  - No fim mostra pontos e precisão; com sessão iniciada vai para o
 *    ranking (evento "gamecat:pontuacao").
 *
 * Teclado: Espaço/Enter começa; durante o jogo, o rato (ou o dedo) aponta.
 */
import { aleatorio, criarCena, teclaParaJogo, tornarInterativo } from './base.js';
import { efeito, musica } from './som.js';

const DURACAO = 30;

export default function montar(elemento, props = {}) {
    let estado = 'espera'; // espera | jogo | fim
    let alvos = [];
    let faiscas = [];
    let textos = [];
    let tempoRestante = DURACAO;
    let pontos = 0;
    let disparos = 0;
    let acertos = 0;
    let combo = 0;
    let proximoAlvo = 0;
    let mira = { x: -100, y: -100 };
    let cena = { largura: 0, altura: 0 };
    let pararMusica = null;

    function comecar() {
        estado = 'jogo';
        alvos = [];
        tempoRestante = DURACAO;
        pontos = disparos = acertos = combo = 0;
        proximoAlvo = 0.2;
        if (props.ranking) window.dispatchEvent(new CustomEvent('gamecat:partida', { detail: { jogo: 'mira' } }));
        pararMusica?.();
        pararMusica = musica('mira');
    }

    function terminar() {
        estado = 'fim';
        pararMusica?.();
        pararMusica = null;
        efeito('fim');
        if (props.ranking) {
            window.dispatchEvent(new CustomEvent('gamecat:pontuacao', { detail: { jogo: 'mira', pontos } }));
        }
    }

    function novoAlvo() {
        const progresso = 1 - tempoRestante / DURACAO; // 0 → 1
        const raio = Math.max(14, Math.min(cena.largura, cena.altura) * (0.075 - progresso * 0.04));
        alvos.push({
            x: aleatorio(raio + 10, cena.largura - raio - 10),
            y: aleatorio(raio + 50, cena.altura - raio - 10),
            raio,
            vida: 2.2 - progresso * 1.1,
            total: 2.2 - progresso * 1.1,
            nascer: 0,
        });
    }

    function disparar(x, y) {
        if (estado !== 'jogo') {
            if (estado === 'espera' || estado === 'fim') comecar();
            return;
        }
        disparos++;
        efeito('tiro');
        // O alvo mais recente por cima
        for (let i = alvos.length - 1; i >= 0; i--) {
            const a = alvos[i];
            const d = Math.hypot(x - a.x, y - a.y);
            if (d <= a.raio) {
                acertos++;
                combo = Math.min(combo + 1, 25);
                const precisao = 1 - d / a.raio; // 1 = centro
                const ganho = Math.round((40 + precisao * 60) * (1 + Math.floor(combo / 5)));
                pontos += ganho;
                alvos.splice(i, 1);
                efeito('alvo');
                textos.push({ x: a.x, y: a.y, texto: `+${ganho}`, vida: 0.7 });
                for (let k = 0; k < 14; k++) {
                    const ang = aleatorio(0, Math.PI * 2);
                    const v = aleatorio(60, 220);
                    faiscas.push({ x: a.x, y: a.y, vx: Math.cos(ang) * v, vy: Math.sin(ang) * v, vida: aleatorio(0.3, 0.6) });
                }
                return;
            }
        }
        combo = 0;
        pontos = Math.max(0, pontos - 15);
        efeito('falha');
        textos.push({ x, y, texto: '-15', vida: 0.6, cor: '255,82,82' });
    }

    function iniciar(c) {
        cena = c;
    }

    function texto(ctx, conteudo, x, y, tamanho, cor, alinhar = 'center') {
        ctx.font = `700 ${tamanho}px "Pixelify Sans Variable", sans-serif`;
        ctx.textAlign = alinhar;
        ctx.textBaseline = 'middle';
        ctx.fillStyle = cor;
        ctx.fillText(conteudo, x, y);
    }

    function desenhar(ctx, c, dt, tempo) {
        cena = c;
        const { largura, altura } = c;
        ctx.clearRect(0, 0, largura, altura);

        // Grelha de fundo, estilo campo de treino
        ctx.strokeStyle = 'rgba(77,141,255,0.07)';
        ctx.lineWidth = 1;
        for (let x = 0; x < largura; x += 40) { ctx.beginPath(); ctx.moveTo(x + 0.5, 0); ctx.lineTo(x + 0.5, altura); ctx.stroke(); }
        for (let y = 0; y < altura; y += 40) { ctx.beginPath(); ctx.moveTo(0, y + 0.5); ctx.lineTo(largura, y + 0.5); ctx.stroke(); }

        if (estado === 'jogo') {
            tempoRestante -= dt;
            if (tempoRestante <= 0) {
                tempoRestante = 0;
                terminar();
            }
            proximoAlvo -= dt;
            if (proximoAlvo <= 0 && alvos.length < 4) {
                novoAlvo();
                proximoAlvo = Math.max(0.35, 0.9 - (1 - tempoRestante / DURACAO) * 0.5);
            }
        }

        // Alvos: anéis concêntricos que encolhem até desaparecer
        for (const a of alvos) {
            a.vida -= dt;
            a.nascer = Math.min(1, a.nascer + dt * 6);
            const escala = a.nascer * Math.max(0.15, a.vida / a.total);
            const r = a.raio * escala;
            [[1, '#ff3ec9'], [0.66, '#f8fafc'], [0.33, '#ff3ec9']].forEach(([f, cor]) => {
                ctx.beginPath();
                ctx.arc(a.x, a.y, r * f, 0, Math.PI * 2);
                ctx.fillStyle = cor;
                ctx.fill();
            });
            ctx.beginPath();
            ctx.arc(a.x, a.y, a.raio + 4, -Math.PI / 2, -Math.PI / 2 + Math.PI * 2 * (a.vida / a.total));
            ctx.strokeStyle = 'rgba(255,213,79,0.6)';
            ctx.lineWidth = 2;
            ctx.stroke();
        }
        const antes = alvos.length;
        alvos = alvos.filter((a) => a.vida > 0);
        if (estado === 'jogo' && alvos.length < antes) combo = 0; // deixou escapar

        for (const f of faiscas) {
            f.x += f.vx * dt;
            f.y += f.vy * dt;
            f.vida -= dt;
            ctx.fillStyle = `rgba(255,213,79,${Math.max(0, f.vida * 2)})`;
            ctx.fillRect(f.x, f.y, 3, 3);
        }
        faiscas = faiscas.filter((f) => f.vida > 0);
        for (const t of textos) {
            t.y -= 30 * dt;
            t.vida -= dt;
            texto(ctx, t.texto, t.x, t.y, 16, `rgba(${t.cor || '255,213,79'},${Math.max(0, t.vida * 1.6)})`);
        }
        textos = textos.filter((t) => t.vida > 0);

        // HUD
        texto(ctx, `PONTOS ${pontos}`, 16, 24, 15, 'rgba(226,232,240,0.9)', 'left');
        texto(ctx, `${Math.ceil(tempoRestante)} s`, largura / 2, 24, 18, tempoRestante < 6 ? '#ff5252' : '#ffffff');
        texto(ctx, combo >= 5 ? `COMBO x${1 + Math.floor(combo / 5)}` : `combo ${combo}`, largura - 16, 24, 15, combo >= 5 ? '#ffd54f' : 'rgba(203,213,225,0.7)', 'right');

        if (estado === 'espera') {
            texto(ctx, 'MIRA', largura / 2, altura * 0.38, 44, '#ffffff');
            texto(ctx, '30 segundos: acerta nos alvos, de preferência no centro', largura / 2, altura * 0.38 + 42, 15, 'rgba(203,213,225,0.85)');
            texto(ctx, 'Clica ou carrega em Espaço para começar', largura / 2, altura * 0.38 + 70, 13, 'rgba(203,213,225,0.6)');
        } else if (estado === 'fim') {
            const precisao = disparos ? Math.round((acertos / disparos) * 100) : 0;
            texto(ctx, 'TEMPO!', largura / 2, altura * 0.36, 44, '#ff3ec9');
            texto(ctx, `${pontos} pontos · ${acertos} alvos · ${precisao}% de precisão`, largura / 2, altura * 0.36 + 42, 16, '#ffffff');
            texto(ctx, 'Clica ou Espaço para jogar outra vez', largura / 2, altura * 0.36 + 72, 13, 'rgba(203,213,225,0.7)');
        }

        // Mira (no lugar do cursor)
        if (mira.x > 0) {
            ctx.strokeStyle = '#22d3ee';
            ctx.lineWidth = 2;
            ctx.beginPath();
            ctx.arc(mira.x, mira.y, 12, 0, Math.PI * 2);
            ctx.moveTo(mira.x - 20, mira.y); ctx.lineTo(mira.x - 6, mira.y);
            ctx.moveTo(mira.x + 6, mira.y); ctx.lineTo(mira.x + 20, mira.y);
            ctx.moveTo(mira.x, mira.y - 20); ctx.lineTo(mira.x, mira.y - 6);
            ctx.moveTo(mira.x, mira.y + 6); ctx.lineTo(mira.x, mira.y + 20);
            ctx.stroke();
        }
    }

    const posicao = (evento) => {
        const caixa = elemento.getBoundingClientRect();
        return [evento.clientX - caixa.left, evento.clientY - caixa.top];
    };
    const aoMover = (evento) => ([mira.x, mira.y] = posicao(evento));
    const aoSair = () => (mira = { x: -100, y: -100 });
    const aoCarregar = (evento) => {
        evento.preventDefault();
        elemento.focus({ preventScroll: true });
        disparar(...posicao(evento));
    };
    const aoTeclar = (evento) => {
        if (!teclaParaJogo(evento, elemento)) return;
        if (evento.code === 'Space' && estado !== 'jogo') {
            evento.preventDefault();
            comecar();
        }
    };

    tornarInterativo(elemento, 'Jogo Mira: clica nos alvos durante 30 segundos. Espaço começa.');
    elemento.style.cursor = 'none';
    elemento.addEventListener('pointermove', aoMover);
    elemento.addEventListener('pointerleave', aoSair);
    elemento.addEventListener('pointerdown', aoCarregar);
    window.addEventListener('keydown', aoTeclar);
    const destruirCena = criarCena(elemento, { iniciar, desenhar });

    return () => {
        pararMusica?.();
        elemento.removeEventListener('pointermove', aoMover);
        elemento.removeEventListener('pointerleave', aoSair);
        elemento.removeEventListener('pointerdown', aoCarregar);
        window.removeEventListener('keydown', aoTeclar);
        destruirCena();
    };
}
