/**
 * "Caleidoscópio" (zona de descanso): desenha com o rato ou o dedo e o
 * traço repete-se em 8 espelhos à volta do centro, com cores que mudam.
 * Cada traço toca uma nota suave (escala pentatónica: soa sempre bem).
 *
 *  - Arrastar: desenhar. Os traços vão desvanecendo devagar.
 *  - Duplo clique ou tecla Delete/C: limpar.
 *  - Teclas 4, 6 e 8: número de espelhos.
 *  - Parado alguns segundos, desenha sozinho para não ficar vazio.
 */
import { criarCena, tornarInterativo } from './base.js';
import { musica, nota } from './som.js';

// Pentatónica de Dó (C, D, E, G, A) em duas oitavas
const ESCALA = [261.63, 293.66, 329.63, 392.0, 440.0, 523.25, 587.33, 659.25, 783.99, 880.0];

export default function montar(elemento) {
    let espelhos = 8;
    let cena = { largura: 1, altura: 1 };
    let ultimo = null;
    let carregado = false;
    let tom = 200;
    let parado = 0;
    let automatico = { angulo: 0, raio: 0 };
    let distanciaNota = 0;
    let pararMusica = null;
    let telaTracos = null;
    let tracosCtx = null;

    function iniciar(c) {
        cena = c;
        // Os traços vivem numa tela à parte, que desvanece aos poucos
        telaTracos = document.createElement('canvas');
        telaTracos.width = c.canvas.width;
        telaTracos.height = c.canvas.height;
        tracosCtx = telaTracos.getContext('2d');
        tracosCtx.setTransform(c.canvas.width / c.largura, 0, 0, c.canvas.height / c.altura, 0, 0);
        tracosCtx.lineCap = 'round';
        tracosCtx.globalCompositeOperation = 'lighter';
    }

    function limpar() {
        tracosCtx?.clearRect(0, 0, cena.largura, cena.altura);
    }

    function traco(de, ate) {
        const cx = cena.largura / 2;
        const cy = cena.altura / 2;
        tom = (tom + 0.8) % 360;
        tracosCtx.strokeStyle = `hsla(${tom}, 90%, 62%, 0.85)`;
        tracosCtx.shadowColor = `hsl(${tom}, 90%, 60%)`;
        tracosCtx.shadowBlur = 8;
        tracosCtx.lineWidth = 2.5;

        for (let i = 0; i < espelhos; i++) {
            const angulo = (Math.PI * 2 * i) / espelhos;
            for (const espelho of [1, -1]) {
                tracosCtx.save();
                tracosCtx.translate(cx, cy);
                tracosCtx.rotate(angulo);
                tracosCtx.scale(1, espelho);
                tracosCtx.beginPath();
                tracosCtx.moveTo(de.x - cx, de.y - cy);
                tracosCtx.lineTo(ate.x - cx, ate.y - cy);
                tracosCtx.stroke();
                tracosCtx.restore();
            }
        }

        // Nota a cada bocado de traço, mais aguda quanto mais longe do centro
        distanciaNota += Math.hypot(ate.x - de.x, ate.y - de.y);
        if (distanciaNota > 70) {
            distanciaNota = 0;
            const longe = Math.min(1, Math.hypot(ate.x - cx, ate.y - cy) / (Math.min(cx, cy)));
            nota(ESCALA[Math.min(ESCALA.length - 1, Math.floor(longe * ESCALA.length))], 0.05);
        }
    }

    function desenhar(ctx, c, dt, tempo) {
        if (!tracosCtx) return;

        // Desvanecer devagar
        tracosCtx.save();
        tracosCtx.globalCompositeOperation = 'destination-out';
        tracosCtx.fillStyle = 'rgba(0,0,0,0.012)';
        tracosCtx.fillRect(0, 0, c.largura, c.altura);
        tracosCtx.restore();

        // Sozinho há algum tempo: desenha uma flor lenta
        parado += dt;
        if (parado > 4 && !carregado) {
            const cx = c.largura / 2;
            const cy = c.altura / 2;
            const antes = { x: cx + Math.cos(automatico.angulo) * automatico.raio, y: cy + Math.sin(automatico.angulo) * automatico.raio };
            automatico.angulo += dt * 1.3;
            automatico.raio = Math.min(c.largura, c.altura) * (0.25 + 0.18 * Math.sin(tempo * 0.7));
            const depois = { x: cx + Math.cos(automatico.angulo) * automatico.raio, y: cy + Math.sin(automatico.angulo) * automatico.raio };
            const antesNota = distanciaNota;
            traco(antes, depois);
            distanciaNota = Math.min(distanciaNota, antesNota + 1); // o desenho automático não toca notas
        }

        ctx.clearRect(0, 0, c.largura, c.altura);
        ctx.drawImage(telaTracos, 0, 0, c.largura, c.altura);

        // Centro e dica
        ctx.fillStyle = 'rgba(255,255,255,0.5)';
        ctx.beginPath();
        ctx.arc(c.largura / 2, c.altura / 2, 2.5, 0, Math.PI * 2);
        ctx.fill();
        ctx.font = '600 13px "Pixelify Sans Variable", sans-serif';
        ctx.textAlign = 'left';
        ctx.textBaseline = 'top';
        ctx.fillStyle = 'rgba(203,213,225,0.65)';
        ctx.fillText(`${espelhos} espelhos · teclas 4, 6, 8 · duplo clique limpa`, 14, 12);
    }

    const posicao = (evento) => {
        const caixa = elemento.getBoundingClientRect();
        return { x: evento.clientX - caixa.left, y: evento.clientY - caixa.top };
    };
    const aoCarregar = (evento) => {
        elemento.focus({ preventScroll: true });
        carregado = true;
        parado = 0;
        ultimo = posicao(evento);
        if (!pararMusica) pararMusica = musica('calma');
    };
    const aoMover = (evento) => {
        if (!carregado) return;
        const agora = posicao(evento);
        traco(ultimo, agora);
        ultimo = agora;
        parado = 0;
    };
    const aoLargar = () => (carregado = false);
    const aoTeclar = (evento) => {
        if (document.activeElement !== elemento) return;
        if (['4', '6', '8'].includes(evento.key)) espelhos = Number(evento.key);
        if (['Delete', 'Backspace'].includes(evento.key) || evento.key.toLowerCase() === 'c') limpar();
    };

    tornarInterativo(elemento, 'Caleidoscópio: arrasta para desenhar com 8 espelhos. Duplo clique limpa.');
    elemento.style.touchAction = 'none';
    elemento.addEventListener('pointerdown', aoCarregar);
    elemento.addEventListener('pointermove', aoMover);
    window.addEventListener('pointerup', aoLargar);
    elemento.addEventListener('dblclick', limpar);
    elemento.addEventListener('keydown', aoTeclar);
    const destruirCena = criarCena(elemento, { iniciar, desenhar });

    return () => {
        pararMusica?.();
        elemento.removeEventListener('pointerdown', aoCarregar);
        elemento.removeEventListener('pointermove', aoMover);
        window.removeEventListener('pointerup', aoLargar);
        elemento.removeEventListener('dblclick', limpar);
        elemento.removeEventListener('keydown', aoTeclar);
        destruirCena();
    };
}
