/**
 * "Plástico de bolhas" (zona de descanso): uma folha de bolhas para
 * rebentar com o rato ou o dedo (dá para arrastar e rebentar várias).
 * Cada bolha faz um "pop" curto (estalo() em som.js, que respeita o botão
 * de som). Quando acabam, chega uma folha nova.
 */
import { aleatorio, criarCena, tornarInterativo } from './base.js';
import { estalo } from './som.js';

export default function montar(elemento) {
    let bolhas = [];
    let particulas = [];
    let raio = 22;
    let rebentadas = 0;
    let novaFolha = 0;
    let carregado = false;
    let medida = { largura: 0, altura: 0 };
    let rato = { x: -999, y: -999 };

    /** Ao redimensionar só refaz a folha se o tamanho mudar a sério (ex.: rodar o telemóvel). */
    function iniciar(cena) {
        if (bolhas.length && Math.abs(cena.largura - medida.largura) < 60 && Math.abs(cena.altura - medida.altura) < 60) return;
        medida = { largura: cena.largura, altura: cena.altura };
        encher(cena);
    }

    function encher(cena) {
        raio = Math.max(16, Math.min(26, cena.largura / 26));
        const passo = raio * 2.3;
        const colunas = Math.floor((cena.largura - passo / 2) / passo);
        const linhas = Math.floor((cena.altura - passo * 0.9) / (passo * 0.87));
        const x0 = (cena.largura - (colunas - 1) * passo - passo / 2) / 2;
        const y0 = (cena.altura - (linhas - 1) * passo * 0.87) / 2;
        bolhas = [];
        for (let l = 0; l < linhas; l++) {
            for (let c = 0; c < colunas; c++) {
                bolhas.push({ x: x0 + c * passo + (l % 2 ? passo / 2 : 0), y: y0 + l * passo * 0.87, viva: true, escala: 0, atraso: (l + c) * 0.025 });
            }
        }
    }

    function rebentar(x, y) {
        for (const b of bolhas) {
            if (b.viva && (b.x - x) ** 2 + (b.y - y) ** 2 < raio * raio) {
                b.viva = false;
                b.pop = 1;
                rebentadas++;
                estalo();
                for (let i = 0; i < 8; i++) {
                    const a = aleatorio(0, Math.PI * 2);
                    particulas.push({ x: b.x, y: b.y, vx: Math.cos(a) * aleatorio(40, 120), vy: Math.sin(a) * aleatorio(40, 120), vida: 0.5 });
                }
                if (bolhas.every((outra) => !outra.viva)) novaFolha = 1.2;
                return;
            }
        }
    }

    function desenhar(ctx, cena, dt, tempo) {
        ctx.clearRect(0, 0, cena.largura, cena.altura);

        if (novaFolha > 0) {
            novaFolha -= dt;
            if (novaFolha <= 0) encher(cena);
        }

        for (const b of bolhas) {
            b.atraso -= dt;
            if (b.atraso <= 0) b.escala = Math.min(1, b.escala + dt * 4);
            const perto = b.viva && (b.x - rato.x) ** 2 + (b.y - rato.y) ** 2 < raio * raio;
            const r = raio * (0.6 + 0.4 * b.escala) * (perto ? 1.06 : 1);

            if (b.viva) {
                const g = ctx.createRadialGradient(b.x - r * 0.35, b.y - r * 0.4, r * 0.1, b.x, b.y, r);
                g.addColorStop(0, 'rgba(255,255,255,0.55)');
                g.addColorStop(0.35, 'rgba(122,168,255,0.28)');
                g.addColorStop(1, 'rgba(77,141,255,0.10)');
                ctx.fillStyle = g;
                ctx.beginPath();
                ctx.arc(b.x, b.y, r, 0, Math.PI * 2);
                ctx.fill();
                ctx.strokeStyle = perto ? 'rgba(255,62,201,0.8)' : 'rgba(148,180,255,0.35)';
                ctx.lineWidth = 1.2;
                ctx.stroke();
            } else {
                // Bolha rebentada: fica achatada e enrugada
                b.pop = Math.max(0, (b.pop || 0) - dt * 3);
                ctx.strokeStyle = 'rgba(148,163,184,0.25)';
                ctx.lineWidth = 1;
                ctx.beginPath();
                ctx.ellipse(b.x, b.y + 2, raio * 0.8, raio * (0.35 + b.pop * 0.5), 0, 0, Math.PI * 2);
                ctx.stroke();
            }
        }

        for (const q of particulas) {
            q.x += q.vx * dt;
            q.y += q.vy * dt;
            q.vida -= dt;
            ctx.fillStyle = `rgba(255,62,201,${Math.max(0, q.vida * 2)})`;
            ctx.fillRect(q.x, q.y, 2.5, 2.5);
        }
        particulas = particulas.filter((q) => q.vida > 0);

        ctx.font = '600 13px "Pixelify Sans Variable", sans-serif';
        ctx.textAlign = 'left';
        ctx.textBaseline = 'top';
        ctx.fillStyle = 'rgba(203,213,225,0.75)';
        ctx.fillText(`Bolhas rebentadas: ${rebentadas}`, 14, 12);
        if (novaFolha > 0) {
            ctx.textAlign = 'center';
            ctx.font = '700 22px "Pixelify Sans Variable", sans-serif';
            ctx.fillStyle = `rgba(255,255,255,${Math.min(1, novaFolha)})`;
            ctx.fillText('Folha nova a caminho…', cena.largura / 2, cena.altura / 2 - 11);
        }
    }

    const posicao = (evento) => {
        const caixa = elemento.getBoundingClientRect();
        return [evento.clientX - caixa.left, evento.clientY - caixa.top];
    };
    const aoCarregar = (evento) => {
        carregado = true;
        rebentar(...posicao(evento));
    };
    const aoMover = (evento) => {
        [rato.x, rato.y] = posicao(evento);
        if (carregado) rebentar(rato.x, rato.y);
    };
    const aoLargar = () => (carregado = false);
    const aoSair = () => {
        carregado = false;
        rato = { x: -999, y: -999 };
    };

    tornarInterativo(elemento, 'Plástico de bolhas: clica ou arrasta para rebentar as bolhas.');
    elemento.addEventListener('pointerdown', aoCarregar);
    elemento.addEventListener('pointermove', aoMover);
    window.addEventListener('pointerup', aoLargar);
    elemento.addEventListener('pointerleave', aoSair);

    const destruirCena = criarCena(elemento, { iniciar, desenhar });

    return () => {
        elemento.removeEventListener('pointerdown', aoCarregar);
        elemento.removeEventListener('pointermove', aoMover);
        window.removeEventListener('pointerup', aoLargar);
        elemento.removeEventListener('pointerleave', aoSair);
        destruirCena();
    };
}
