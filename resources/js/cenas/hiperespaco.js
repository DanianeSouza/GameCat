/**
 * Cena "hiperespaço" (entrar e criar conta): estrelas a passar em
 * velocidade de salto, como o arranque de um jogo. O ponto de fuga segue
 * o rato devagar, e de tempos a tempos há um "salto" em que tudo acelera
 * e as estrelas viram riscos compridos.
 *
 * No centro, um anel de luz pulsa como um portal.
 */
import { aleatorio, criarCena } from './base.js';

const CORES = ['#ffffff', '#cbd5e1', '#4d8dff', '#7aa8ff', '#ff3ec9', '#22d3ee'];

export default function montar(elemento, props = {}) {
    const total = props.estrelas || 520;
    let estrelas = [];
    let fuga = { x: 0, y: 0 };
    let alvo = { x: 0, y: 0 };
    let velocidade = 0.25;
    let proximoSalto = 4;
    let salto = 0;

    function novaEstrela(longe = false) {
        return {
            x: aleatorio(-1, 1),
            y: aleatorio(-1, 1),
            z: longe ? 1 : aleatorio(0.05, 1),
            cor: CORES[Math.floor(Math.random() * CORES.length)],
            px: null,
            py: null,
        };
    }

    function iniciar(cena) {
        estrelas = Array.from({ length: total }, () => novaEstrela());
        fuga = { x: cena.largura / 2, y: cena.altura / 2 };
        alvo = { ...fuga };
    }

    // O ponto de fuga inclina-se um pouco para o lado do rato
    function aoMoverRato(evento) {
        const caixa = elemento.getBoundingClientRect();
        const nx = (evento.clientX - caixa.left) / caixa.width - 0.5;
        const ny = (evento.clientY - caixa.top) / caixa.height - 0.5;
        alvo = { x: caixa.width * (0.5 - nx * 0.25), y: caixa.height * (0.5 - ny * 0.25) };
    }
    window.addEventListener('pointermove', aoMoverRato, { passive: true });

    function desenhar(ctx, cena, dt, tempo) {
        // Rasto: em vez de limpar, escurece um pouco o frame anterior
        ctx.globalCompositeOperation = 'destination-out';
        ctx.fillStyle = `rgba(0,0,0,${salto > 0 ? 0.25 : 0.45})`;
        ctx.fillRect(0, 0, cena.largura, cena.altura);
        ctx.globalCompositeOperation = 'lighter';

        // Saltos periódicos: acelera e abranda suavemente
        proximoSalto -= dt;
        if (proximoSalto <= 0) {
            salto = 1.6;
            proximoSalto = aleatorio(6, 10);
        }
        if (salto > 0) salto -= dt;
        const desejada = salto > 0 ? 1.6 : 0.25;
        velocidade += (desejada - velocidade) * Math.min(1, dt * 2.5);

        fuga.x += (alvo.x - fuga.x) * Math.min(1, dt * 1.5);
        fuga.y += (alvo.y - fuga.y) * Math.min(1, dt * 1.5);

        const escala = Math.max(cena.largura, cena.altura) * 0.6;
        ctx.lineCap = 'round';

        for (const e of estrelas) {
            e.z -= velocidade * dt;
            if (e.z <= 0.02) {
                Object.assign(e, novaEstrela(true));
                continue;
            }
            const x = fuga.x + (e.x / e.z) * escala * 0.5;
            const y = fuga.y + (e.y / e.z) * escala * 0.5;
            if (x < -50 || x > cena.largura + 50 || y < -50 || y > cena.altura + 50) {
                Object.assign(e, novaEstrela(true));
                continue;
            }
            const brilho = Math.min(1, (1 - e.z) * 1.4);
            if (e.px !== null) {
                ctx.strokeStyle = e.cor;
                ctx.globalAlpha = brilho;
                ctx.lineWidth = Math.max(0.6, (1 - e.z) * 2.6);
                ctx.beginPath();
                ctx.moveTo(e.px, e.py);
                ctx.lineTo(x, y);
                ctx.stroke();
            }
            e.px = x;
            e.py = y;
        }
        ctx.globalAlpha = 1;

        // Portal: anel que pulsa no ponto de fuga
        const raio = Math.min(cena.largura, cena.altura) * (0.14 + Math.sin(tempo * 1.4) * 0.01);
        const anel = ctx.createRadialGradient(fuga.x, fuga.y, raio * 0.7, fuga.x, fuga.y, raio * 1.3);
        anel.addColorStop(0, 'rgba(77,141,255,0)');
        anel.addColorStop(0.5, `rgba(255,62,201,${0.05 + velocidade * 0.04})`);
        anel.addColorStop(1, 'rgba(77,141,255,0)');
        ctx.fillStyle = anel;
        ctx.beginPath();
        ctx.arc(fuga.x, fuga.y, raio * 1.3, 0, Math.PI * 2);
        ctx.fill();

        ctx.globalCompositeOperation = 'source-over';
    }

    const destruirCena = criarCena(elemento, { iniciar, desenhar });

    return () => {
        window.removeEventListener('pointermove', aoMoverRato);
        destruirCena();
    };
}
