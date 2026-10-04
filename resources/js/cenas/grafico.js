/**
 * Cena "gráfico vivo" (estatísticas): barras que sobem e descem como um
 * equalizador, uma linha de tendência que se vai desenhando por cima com
 * um ponto luminoso na ponta, e uma grelha discreta por trás.
 *
 * Os valores vêm de ondas somadas (sem aleatório a cada frame), por isso o
 * movimento é suave e contínuo.
 */
import { criarCena, rgba } from './base.js';

export default function montar(elemento, props = {}) {
    const corBarra = props.corBarra || '#4d8dff';
    const corLinha = props.corLinha || '#ff3ec9';
    let barras = 18;
    let x0 = 0;

    function iniciar(cena) {
        x0 = cena.largura * 0.32;
        barras = Math.max(10, Math.min(26, Math.round((cena.largura - x0) / 26)));
    }

    /** Valor entre 0 e 1 para a barra i no instante t. */
    function valor(i, t) {
        return 0.45
            + 0.25 * Math.sin(i * 0.55 + t * 0.9)
            + 0.15 * Math.sin(i * 1.7 - t * 1.6)
            + 0.08 * Math.sin(i * 3.1 + t * 2.3);
    }

    function desenhar(ctx, cena, dt, tempo) {
        const { largura, altura } = cena;
        ctx.clearRect(0, 0, largura, altura);

        const topo = altura * 0.14;
        const base = altura * 0.88;
        const area = largura - x0 - 16;
        const passo = area / barras;

        // Grelha
        ctx.strokeStyle = 'rgba(148,163,184,0.08)';
        ctx.lineWidth = 1;
        for (let k = 0; k <= 4; k++) {
            const y = Math.round(topo + ((base - topo) * k) / 4) + 0.5;
            ctx.beginPath();
            ctx.moveTo(x0, y);
            ctx.lineTo(largura - 16, y);
            ctx.stroke();
        }

        // Barras com gradiente
        const pontos = [];
        for (let i = 0; i < barras; i++) {
            const v = Math.max(0.06, Math.min(1, valor(i, tempo)));
            const h = (base - topo) * v;
            const x = x0 + i * passo + passo * 0.18;
            const l = passo * 0.64;
            const gradiente = ctx.createLinearGradient(0, base - h, 0, base);
            gradiente.addColorStop(0, rgba(corBarra, 0.9));
            gradiente.addColorStop(1, rgba(corBarra, 0.12));
            ctx.fillStyle = gradiente;
            ctx.beginPath();
            ctx.roundRect(x, base - h, l, h, [4, 4, 0, 0]);
            ctx.fill();
            pontos.push({ x: x + l / 2, y: base - h - (base - topo) * 0.08 * (1 + Math.sin(i + tempo)) });
        }

        // Linha de tendência que se desenha da esquerda para a direita, em ciclo
        const progresso = (tempo % 7) / 5; // 5 s a desenhar, 2 s completa
        const visiveis = Math.min(pontos.length, Math.max(2, Math.floor(progresso * pontos.length) + 1));
        ctx.beginPath();
        pontos.slice(0, visiveis).forEach((pt, i) => {
            if (i === 0) ctx.moveTo(pt.x, pt.y);
            else {
                const ant = pontos[i - 1];
                const meio = (ant.x + pt.x) / 2;
                ctx.bezierCurveTo(meio, ant.y, meio, pt.y, pt.x, pt.y);
            }
        });
        ctx.strokeStyle = corLinha;
        ctx.lineWidth = 2;
        ctx.shadowColor = corLinha;
        ctx.shadowBlur = 12;
        ctx.stroke();

        const ponta = pontos[visiveis - 1];
        ctx.beginPath();
        ctx.arc(ponta.x, ponta.y, 4 + Math.sin(tempo * 6), 0, Math.PI * 2);
        ctx.fillStyle = '#fff';
        ctx.fill();
        ctx.shadowBlur = 0;
    }

    return criarCena(elemento, { iniciar, desenhar });
}
