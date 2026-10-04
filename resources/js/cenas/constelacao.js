/**
 * Cena "constelação" (cabeçalho do dashboard): pontos que flutuam devagar e
 * se ligam por linhas quando ficam perto uns dos outros, como uma rede de
 * jogos, estúdios e jogadores. De vez em quando um "sinal" luminoso
 * percorre uma das ligações. O rato (em qualquer ponto do cabeçalho) atrai
 * ligeiramente os pontos mais próximos.
 *
 * Decorativa: fica atrás do texto, com máscara para a esquerda.
 */
import { aleatorio, criarCena, rgba } from './base.js';

const CORES = ['#4d8dff', '#38c8ff', '#ff3ec9', '#a78bfa'];
const DISTANCIA = 130; // até onde dois pontos se ligam (px)

export default function montar(elemento, props = {}) {
    const densidade = props.densidade ?? 1;
    let pontos = [];
    let sinais = [];
    let proximoSinal = 1;
    const rato = { x: -9999, y: -9999 };

    function iniciar(cena) {
        const total = Math.round(Math.min(90, Math.max(30, (cena.largura * cena.altura) / 3200)) * densidade);
        // Mantém os pontos que já existem (o redimensionar não "salta")
        while (pontos.length < total) {
            pontos.push({
                x: aleatorio(0, cena.largura),
                y: aleatorio(0, cena.altura),
                vx: aleatorio(-12, 12),
                vy: aleatorio(-8, 8),
                r: aleatorio(1, 2.4),
                cor: CORES[Math.floor(Math.random() * CORES.length)],
                fase: aleatorio(0, Math.PI * 2),
            });
        }
        pontos.length = total;
        sinais = [];
    }

    function desenhar(ctx, cena, dt, tempo) {
        const { largura, altura } = cena;
        ctx.clearRect(0, 0, largura, altura);

        for (const p of pontos) {
            // Atração suave para o rato
            const dx = rato.x - p.x;
            const dy = rato.y - p.y;
            const d2 = dx * dx + dy * dy;
            if (d2 < 160 * 160) {
                p.vx += (dx / 160) * dt * 30;
                p.vy += (dy / 160) * dt * 30;
            }
            // Velocidade limitada e ligeiro atrito
            const v = Math.hypot(p.vx, p.vy);
            if (v > 22) {
                p.vx *= 22 / v;
                p.vy *= 22 / v;
            }
            p.x += p.vx * dt;
            p.y += p.vy * dt;
            if (p.x < -10) p.x = largura + 10;
            if (p.x > largura + 10) p.x = -10;
            if (p.y < -10) p.y = altura + 10;
            if (p.y > altura + 10) p.y = -10;
        }

        // Ligações
        ctx.lineWidth = 1;
        const ligacoes = [];
        for (let i = 0; i < pontos.length; i++) {
            for (let j = i + 1; j < pontos.length; j++) {
                const a = pontos[i];
                const b = pontos[j];
                const d = Math.hypot(a.x - b.x, a.y - b.y);
                if (d < DISTANCIA) {
                    ctx.strokeStyle = rgba(a.cor, (1 - d / DISTANCIA) * 0.55);
                    ctx.beginPath();
                    ctx.moveTo(a.x, a.y);
                    ctx.lineTo(b.x, b.y);
                    ctx.stroke();
                    ligacoes.push([a, b]);
                }
            }
        }

        // Pontos a cintilar
        for (const p of pontos) {
            const brilho = 0.55 + 0.45 * Math.sin(tempo * 1.6 + p.fase);
            ctx.fillStyle = rgba(p.cor, brilho);
            ctx.shadowColor = p.cor;
            ctx.shadowBlur = 8 * brilho;
            ctx.beginPath();
            ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
            ctx.fill();
        }
        ctx.shadowBlur = 0;

        // Sinais a viajar pelas ligações
        proximoSinal -= dt;
        if (proximoSinal <= 0 && ligacoes.length) {
            const [a, b] = ligacoes[Math.floor(Math.random() * ligacoes.length)];
            sinais.push({ a, b, t: 0 });
            proximoSinal = aleatorio(0.3, 0.9);
        }
        sinais = sinais.filter((s) => s.t < 1);
        for (const s of sinais) {
            s.t += dt * 1.4;
            const x = s.a.x + (s.b.x - s.a.x) * s.t;
            const y = s.a.y + (s.b.y - s.a.y) * s.t;
            const alfa = Math.sin(s.t * Math.PI);
            const brilho = ctx.createRadialGradient(x, y, 0, x, y, 7);
            brilho.addColorStop(0, `rgba(255,255,255,${alfa})`);
            brilho.addColorStop(1, 'rgba(255,255,255,0)');
            ctx.fillStyle = brilho;
            ctx.fillRect(x - 7, y - 7, 14, 14);
        }
    }

    // O canvas não apanha cliques (é decorativo): ouvimos o cabeçalho inteiro
    const zona = elemento.closest('.page-header') || elemento.parentElement;
    const aoMover = (evento) => {
        const caixa = elemento.getBoundingClientRect();
        rato.x = evento.clientX - caixa.left;
        rato.y = evento.clientY - caixa.top;
    };
    const aoSair = () => {
        rato.x = -9999;
        rato.y = -9999;
    };
    zona?.addEventListener('pointermove', aoMover);
    zona?.addEventListener('pointerleave', aoSair);
    const destruirCena = criarCena(elemento, { iniciar, desenhar });

    return () => {
        zona?.removeEventListener('pointermove', aoMover);
        zona?.removeEventListener('pointerleave', aoSair);
        destruirCena();
    };
}
