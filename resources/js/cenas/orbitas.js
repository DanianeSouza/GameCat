/**
 * Cena "órbitas" (plataformas): um núcleo de luz com três órbitas
 * inclinadas, e em cada órbita giram os ícones das plataformas
 * (telemóvel, computador, comando). Mobile, PC e consolas à volta do
 * mesmo catálogo.
 *
 * Os ícones são os mesmos do resto do site (Lucide), convertidos em Path2D.
 * Os que estão "atrás" do núcleo ficam mais pequenos e escuros, para dar
 * profundidade 3D sem WebGL.
 */
import Gamepad2 from 'lucide/dist/esm/icons/gamepad-2.mjs';
import Monitor from 'lucide/dist/esm/icons/monitor.mjs';
import Smartphone from 'lucide/dist/esm/icons/smartphone.mjs';
import Joystick from 'lucide/dist/esm/icons/joystick.mjs';
import { aleatorio, criarCena, rgba } from './base.js';

/** Converte os nós de um ícone Lucide (24x24) num único Path2D. */
function caminhoDoIcone(nos) {
    const caminho = new Path2D();
    for (const [tag, a] of nos) {
        if (tag === 'path') {
            caminho.addPath(new Path2D(a.d));
        } else if (tag === 'line') {
            caminho.moveTo(+a.x1, +a.y1);
            caminho.lineTo(+a.x2, +a.y2);
        } else if (tag === 'circle') {
            caminho.moveTo(+a.cx + +a.r, +a.cy);
            caminho.arc(+a.cx, +a.cy, +a.r, 0, Math.PI * 2);
        } else if (tag === 'rect') {
            const r = +(a.rx || 0);
            caminho.roundRect(+(a.x || 0), +(a.y || 0), +a.width, +a.height, r);
        }
    }
    return caminho;
}

export default function montar(elemento, props = {}) {
    const icones = {
        mobile: caminhoDoIcone(Smartphone),
        pc: caminhoDoIcone(Monitor),
        consola: caminhoDoIcone(Gamepad2),
        outra: caminhoDoIcone(Joystick),
    };

    // Cada órbita: raio (fração do tamanho), inclinação, velocidade, cor e o que lá gira
    const ORBITAS = props.orbitas || [
        { raio: 0.32, inclinacao: -0.35, velocidade: 0.35, cor: '#22d3ee', itens: ['mobile', 'mobile'] },
        { raio: 0.52, inclinacao: 0.2, velocidade: -0.22, cor: '#4d8dff', itens: ['pc', 'consola', 'pc'] },
        { raio: 0.74, inclinacao: -0.1, velocidade: 0.14, cor: '#ff3ec9', itens: ['consola', 'outra', 'consola', 'mobile'] },
    ];

    let centro = { x: 0, y: 0 };
    let escala = 1;
    let poeira = [];

    function iniciar(cena) {
        escala = Math.min(cena.largura * 0.4, cena.altura * 1.45);
        centro = { x: cena.largura * 0.56, y: cena.altura * 0.5 };
        poeira = Array.from({ length: 70 }, () => ({
            angulo: aleatorio(0, Math.PI * 2),
            raio: aleatorio(0.15, 0.85),
            velocidade: aleatorio(0.05, 0.2),
            tamanho: aleatorio(0.6, 1.6),
        }));
    }

    /** Ponto numa órbita: elipse achatada (efeito 3D) e rodada pela inclinação. */
    function pontoNaOrbita(orbita, angulo) {
        const rx = orbita.raio * escala;
        const ry = rx * 0.32;
        const x = Math.cos(angulo) * rx;
        const y = Math.sin(angulo) * ry;
        const c = Math.cos(orbita.inclinacao);
        const s = Math.sin(orbita.inclinacao);
        return { x: centro.x + x * c - y * s, y: centro.y + x * s + y * c, profundidade: Math.sin(angulo) };
    }

    function desenharIcone(ctx, item, ponto, cor) {
        const frente = (ponto.profundidade + 1) / 2; // 0 = atrás, 1 = à frente
        const tamanho = escala * (0.065 + frente * 0.045);
        const alfa = 0.35 + frente * 0.65;

        // Bolinha de vidro por trás do ícone
        ctx.beginPath();
        ctx.arc(ponto.x, ponto.y, tamanho * 0.85, 0, Math.PI * 2);
        ctx.fillStyle = `rgba(13,19,48,${0.75 * alfa})`;
        ctx.fill();
        ctx.lineWidth = 1;
        ctx.strokeStyle = rgba(cor, 0.6 * alfa);
        ctx.stroke();

        ctx.save();
        ctx.translate(ponto.x - tamanho * 0.5, ponto.y - tamanho * 0.5);
        ctx.scale(tamanho / 24, tamanho / 24);
        ctx.lineWidth = 2;
        ctx.lineCap = 'round';
        ctx.lineJoin = 'round';
        ctx.strokeStyle = rgba(cor, alfa);
        ctx.shadowColor = cor;
        ctx.shadowBlur = 10 * frente;
        ctx.stroke(icones[item]);
        ctx.restore();
    }

    function desenhar(ctx, cena, dt, tempo) {
        ctx.clearRect(0, 0, cena.largura, cena.altura);

        // Poeira a girar devagar à volta do núcleo
        for (const g of poeira) {
            g.angulo += g.velocidade * dt;
            const x = centro.x + Math.cos(g.angulo) * g.raio * escala;
            const y = centro.y + Math.sin(g.angulo) * g.raio * escala * 0.35;
            ctx.fillStyle = `rgba(203,213,225,${0.15 + 0.25 * Math.abs(Math.sin(tempo + g.angulo * 3))})`;
            ctx.fillRect(x, y, g.tamanho, g.tamanho);
        }

        // Linhas das órbitas
        ctx.lineWidth = 1;
        for (const orbita of ORBITAS) {
            ctx.beginPath();
            for (let i = 0; i <= 80; i++) {
                const pt = pontoNaOrbita(orbita, (i / 80) * Math.PI * 2);
                if (i === 0) ctx.moveTo(pt.x, pt.y);
                else ctx.lineTo(pt.x, pt.y);
            }
            ctx.strokeStyle = rgba(orbita.cor, 0.22);
            ctx.setLineDash([3, 6]);
            ctx.stroke();
        }
        ctx.setLineDash([]);

        // Posição de todos os ícones, para os desenhar por profundidade
        const itens = [];
        ORBITAS.forEach((orbita) => {
            orbita.itens.forEach((item, i) => {
                const angulo = tempo * orbita.velocidade + (i / orbita.itens.length) * Math.PI * 2;
                itens.push({ item, cor: orbita.cor, ponto: pontoNaOrbita(orbita, angulo) });
            });
        });
        itens.sort((a, b) => a.ponto.profundidade - b.ponto.profundidade);

        // Primeiro os de trás, depois o núcleo, depois os da frente
        itens.filter((i) => i.ponto.profundidade < 0).forEach((i) => desenharIcone(ctx, i.item, i.ponto, i.cor));

        const pulso = 1 + Math.sin(tempo * 2) * 0.06;
        const raioNucleo = escala * 0.11 * pulso;
        const brilho = ctx.createRadialGradient(centro.x, centro.y, 0, centro.x, centro.y, raioNucleo * 3);
        brilho.addColorStop(0, 'rgba(255,255,255,0.95)');
        brilho.addColorStop(0.18, 'rgba(77,141,255,0.85)');
        brilho.addColorStop(0.45, 'rgba(255,62,201,0.25)');
        brilho.addColorStop(1, 'rgba(255,62,201,0)');
        ctx.fillStyle = brilho;
        ctx.beginPath();
        ctx.arc(centro.x, centro.y, raioNucleo * 3, 0, Math.PI * 2);
        ctx.fill();

        itens.filter((i) => i.ponto.profundidade >= 0).forEach((i) => desenharIcone(ctx, i.item, i.ponto, i.cor));
    }

    return criarCena(elemento, { iniciar, desenhar });
}
