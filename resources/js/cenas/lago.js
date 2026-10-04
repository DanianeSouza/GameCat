/**
 * "Lago de luz" (zona de descanso): água que faz ondas por onde passa o
 * rato ou o dedo; clicar deixa cair uma gota maior. De vez em quando cai
 * uma gota sozinha, para o lago nunca ficar parado.
 *
 * Simulação clássica de ondas em grelha (duas alturas: a atual e a
 * anterior). A grelha é pequena e é desenhada ampliada e suavizada, por
 * isso é leve mesmo em computadores fracos.
 *
 * Som: cada gota faz "plip" e há água corrente baixinha ao fundo. Só
 * começa depois do primeiro toque (regra dos browsers) e respeita o botão
 * de som da página.
 */
import { criarCena, tornarInterativo } from './base.js';
import { agua, pingo } from './som.js';

const CELULA = 5; // píxeis por célula da grelha

export default function montar(elemento) {
    let colunas = 0;
    let linhas = 0;
    let atual = new Float32Array(0);
    let anterior = new Float32Array(0);
    let tela = null;
    let pintura = null;
    let imagem = null;
    let proximaGota = 0.5;
    let pararAgua = null; // também indica que já houve interação (som permitido)
    let ultimoPingo = 0;

    function iniciar(cena) {
        colunas = Math.ceil(cena.largura / CELULA) + 2;
        linhas = Math.ceil(cena.altura / CELULA) + 2;
        atual = new Float32Array(colunas * linhas);
        anterior = new Float32Array(colunas * linhas);
        tela = document.createElement('canvas');
        tela.width = colunas;
        tela.height = linhas;
        pintura = tela.getContext('2d');
        imagem = pintura.createImageData(colunas, linhas);
    }

    function gota(x, y, forca, raio = 2) {
        const cx = Math.floor(x / CELULA) + 1;
        const cy = Math.floor(y / CELULA) + 1;
        for (let dy = -raio; dy <= raio; dy++) {
            for (let dx = -raio; dx <= raio; dx++) {
                const gx = cx + dx;
                const gy = cy + dy;
                if (gx > 0 && gy > 0 && gx < colunas - 1 && gy < linhas - 1 && dx * dx + dy * dy <= raio * raio) {
                    anterior[gy * colunas + gx] += forca;
                }
            }
        }
    }

    function desenhar(ctx, cena, dt, tempo) {
        proximaGota -= dt;
        if (proximaGota <= 0) {
            gota(Math.random() * cena.largura, Math.random() * cena.altura, 220, 2);
            if (pararAgua) pingo(0.15);
            proximaGota = 0.6 + Math.random() * 1.2;
        }

        // Um passo da simulação
        for (let y = 1; y < linhas - 1; y++) {
            for (let x = 1; x < colunas - 1; x++) {
                const i = y * colunas + x;
                atual[i] = ((anterior[i - 1] + anterior[i + 1] + anterior[i - colunas] + anterior[i + colunas]) / 2 - atual[i]) * 0.975;
            }
        }
        [atual, anterior] = [anterior, atual];

        // Cor: fundo azul-noite; as cristas ficam azuis/ciano, os vales magenta
        const dados = imagem.data;
        for (let i = 0; i < anterior.length; i++) {
            const h = Math.max(-255, Math.min(255, anterior[i]));
            const luz = Math.abs(h);
            const o = i * 4;
            dados[o] = 8 + (h < 0 ? luz * 0.9 : luz * 0.15);
            dados[o + 1] = 12 + (h > 0 ? luz * 0.55 : luz * 0.1);
            dados[o + 2] = 32 + luz * 0.9;
            dados[o + 3] = 255;
        }
        pintura.putImageData(imagem, 0, 0);

        ctx.imageSmoothingEnabled = true;
        ctx.filter = 'blur(2px)'; // apaga o padrão em xadrez típico desta simulação
        ctx.drawImage(tela, 1, 1, colunas - 2, linhas - 2, 0, 0, (colunas - 2) * CELULA, (linhas - 2) * CELULA);
        ctx.filter = 'none';

        // Brilho suave a mover-se, como luz debaixo de água
        const gx = cena.largura * (0.5 + Math.sin(tempo * 0.2) * 0.3);
        const brilho = ctx.createRadialGradient(gx, cena.altura * 0.4, 0, gx, cena.altura * 0.4, cena.largura * 0.6);
        brilho.addColorStop(0, 'rgba(77,141,255,0.10)');
        brilho.addColorStop(1, 'rgba(77,141,255,0)');
        ctx.fillStyle = brilho;
        ctx.fillRect(0, 0, cena.largura, cena.altura);
    }

    let ultimo = 0;
    const posicao = (evento) => {
        const caixa = elemento.getBoundingClientRect();
        return [evento.clientX - caixa.left, evento.clientY - caixa.top];
    };
    const aoMover = (evento) => {
        const agora = performance.now();
        if (agora - ultimo < 16) return;
        ultimo = agora;
        gota(...posicao(evento), 90, 1);
        // Arrastar o dedo também pinga, mas com calma (no máximo ~4 por segundo)
        if (pararAgua && agora - ultimoPingo > 260 && Math.random() < 0.5) {
            ultimoPingo = agora;
            pingo(0.05);
        }
    };
    const aoClicar = (evento) => {
        gota(...posicao(evento), 600, 3);
        if (!pararAgua) pararAgua = agua();
        pingo(0.7);
    };

    // Teclado: Espaço ou Enter deixam cair uma gota num sítio ao acaso
    const aoTeclar = (evento) => {
        if (evento.code !== 'Space' && evento.key !== 'Enter') return;
        evento.preventDefault();
        const caixa = elemento.getBoundingClientRect();
        aoClicar({ clientX: caixa.left + Math.random() * caixa.width, clientY: caixa.top + Math.random() * caixa.height });
    };

    tornarInterativo(elemento, 'Lago de luz: passa o rato ou o dedo pela água para fazer ondas. Espaço deixa cair uma gota.');
    elemento.addEventListener('keydown', aoTeclar);
    elemento.addEventListener('pointermove', aoMover);
    elemento.addEventListener('pointerdown', aoClicar);
    const destruirCena = criarCena(elemento, { iniciar, desenhar });

    return () => {
        pararAgua?.();
        elemento.removeEventListener('keydown', aoTeclar);
        elemento.removeEventListener('pointermove', aoMover);
        elemento.removeEventListener('pointerdown', aoClicar);
        destruirCena();
    };
}
