/**
 * Som dos jogos (chiptune), todo gerado na hora com a Web Audio API:
 * não há ficheiros de áudio para descarregar.
 *
 *  - musica('corrida' | 'mira' | 'pong' | 'calma'): trilha em ciclo
 *    (melodia em onda quadrada + baixo em onda triangular). Devolve a
 *    função para a parar.
 *  - efeito('salto' | 'ponto' | 'fim' | 'tiro' | 'alvo' | 'falha' | 'bola' | 'golo' | 'nivel')
 *  - nota(frequência): nota curta e suave (caleidoscópio).
 *  - pingo(força): o "plip" de uma gota a cair na água (lago).
 *  - estalo(): o "pop" de uma bolha (plástico de bolhas).
 *  - agua(): ruído de água corrente muito baixinho, em ciclo. Devolve a
 *    função para o parar.
 *  - Botões [data-som]: ligam/desligam o som; a escolha fica no browser.
 *
 * Os browsers só deixam tocar som depois de um clique ou tecla, por isso o
 * áudio só arranca quando a pessoa começa a jogar.
 */

const CHAVE = 'gamecat.som';
let contexto = null;
let mestre = null;
const ouvintes = new Set();

function lerPreferencia() {
    try {
        return localStorage.getItem(CHAVE) !== 'desligado';
    } catch {
        return true;
    }
}

let ligado = lerPreferencia();

export const somLigado = () => ligado;

export function alternarSom() {
    ligado = !ligado;
    try {
        localStorage.setItem(CHAVE, ligado ? 'ligado' : 'desligado');
    } catch {
        /* sem armazenamento: vale só para esta página */
    }
    if (mestre) mestre.gain.setTargetAtTime(ligado ? 0.5 : 0, contexto.currentTime, 0.05);
    ouvintes.forEach((fn) => fn(ligado));
    atualizarBotoes();
}

function audio() {
    if (!contexto) {
        const Classe = window.AudioContext || window.webkitAudioContext;
        if (!Classe) return null;
        contexto = new Classe();
        mestre = contexto.createGain();
        mestre.gain.value = ligado ? 0.5 : 0;
        mestre.connect(contexto.destination);
        // Separador escondido: o som pára (e volta quando a pessoa regressa)
        document.addEventListener('visibilitychange', () => {
            if (document.hidden) contexto.suspend();
            else contexto.resume();
        });
    }
    if (contexto.state === 'suspended') contexto.resume();
    return contexto;
}

/** Uma nota: oscilador com envelope rápido (ataque/queda). */
function tocar(freq, inicio, duracao, { tipo = 'square', volume = 0.12, deslizar = null } = {}) {
    const ctx = audio();
    if (!ctx || !freq) return;
    const osc = ctx.createOscillator();
    const ganho = ctx.createGain();
    osc.type = tipo;
    osc.frequency.setValueAtTime(freq, inicio);
    if (deslizar) osc.frequency.exponentialRampToValueAtTime(deslizar, inicio + duracao);
    ganho.gain.setValueAtTime(0.0001, inicio);
    ganho.gain.exponentialRampToValueAtTime(volume, inicio + 0.01);
    ganho.gain.exponentialRampToValueAtTime(0.0001, inicio + duracao);
    osc.connect(ganho).connect(mestre);
    osc.start(inicio);
    osc.stop(inicio + duracao + 0.02);
}

/** Frequência de uma nota MIDI (60 = Dó central). */
const hz = (midi) => (midi ? 440 * 2 ** ((midi - 69) / 12) : 0);

export function efeito(nome) {
    const ctx = audio();
    if (!ctx || !ligado) return;
    const t = ctx.currentTime;
    switch (nome) {
        case 'salto': tocar(hz(72), t, 0.12, { deslizar: hz(84), volume: 0.1 }); break;
        case 'ponto': tocar(hz(84), t, 0.06); tocar(hz(91), t + 0.06, 0.08); break;
        case 'nivel': [72, 76, 79, 84].forEach((n, i) => tocar(hz(n), t + i * 0.07, 0.1)); break;
        case 'fim': [67, 63, 60, 55].forEach((n, i) => tocar(hz(n), t + i * 0.12, 0.16, { tipo: 'triangle', volume: 0.18 })); break;
        case 'tiro': tocar(hz(88), t, 0.07, { deslizar: hz(64), volume: 0.06 }); break;
        case 'alvo': tocar(hz(79), t, 0.05); tocar(hz(86), t + 0.05, 0.09); break;
        case 'falha': tocar(hz(48), t, 0.12, { tipo: 'sawtooth', volume: 0.06 }); break;
        case 'bola': tocar(hz(76), t, 0.04, { volume: 0.08 }); break;
        case 'golo': [60, 64, 67, 72, 76].forEach((n, i) => tocar(hz(n), t + i * 0.06, 0.12)); break;
        default: break;
    }
}

export function nota(freq, volume = 0.06) {
    const ctx = audio();
    if (!ctx || !ligado) return;
    tocar(freq, ctx.currentTime, 0.6, { tipo: 'triangle', volume });
}

/**
 * Gota a cair na água: seno curto cuja frequência sobe depressa (é a bolha
 * de ar a fechar que faz o "plip"), com um eco mais fraco logo a seguir.
 * força entre 0 e 1: gotas grandes soam mais graves e mais altas.
 */
export function pingo(forca = 0.5) {
    const ctx = audio();
    if (!ctx || !ligado) return;
    const t = ctx.currentTime;
    const base = 1400 - forca * 800 + Math.random() * 300;
    const volume = 0.05 + forca * 0.13;
    tocar(base, t, 0.09 + forca * 0.06, { tipo: 'sine', volume, deslizar: base * (2.2 + Math.random() * 0.6) });
    tocar(base * 1.5, t + 0.07, 0.06, { tipo: 'sine', volume: volume * 0.25, deslizar: base * 2.8 });
}

/** "Pop" de uma bolha: ruído muito curto, filtrado numa banda aleatória. */
export function estalo() {
    const ctx = audio();
    if (!ctx || !ligado) return;
    const duracao = 0.06;
    const amostras = ctx.createBuffer(1, Math.ceil(ctx.sampleRate * duracao), ctx.sampleRate);
    const canal = amostras.getChannelData(0);
    for (let i = 0; i < canal.length; i++) canal[i] = (Math.random() * 2 - 1) * (1 - i / canal.length) ** 3;
    const fonte = ctx.createBufferSource();
    fonte.buffer = amostras;
    const filtro = ctx.createBiquadFilter();
    filtro.type = 'bandpass';
    filtro.frequency.value = 900 + Math.random() * 900;
    const volume = ctx.createGain();
    volume.gain.value = 0.6;
    fonte.connect(filtro).connect(volume).connect(mestre);
    fonte.start();
}

/** Água ao fundo: ruído castanho filtrado, com o volume a ondular devagar. */
export function agua() {
    const ctx = audio();
    if (!ctx) return () => {};
    const segundos = 3;
    const buffer = ctx.createBuffer(1, ctx.sampleRate * segundos, ctx.sampleRate);
    const dados = buffer.getChannelData(0);
    let ultimo = 0;
    for (let i = 0; i < dados.length; i++) {
        ultimo = (ultimo + 0.02 * (Math.random() * 2 - 1)) / 1.02; // ruído castanho
        dados[i] = ultimo * 3.5;
    }
    const fonte = ctx.createBufferSource();
    fonte.buffer = buffer;
    fonte.loop = true;
    const filtro = ctx.createBiquadFilter();
    filtro.type = 'lowpass';
    filtro.frequency.value = 650;
    const ganho = ctx.createGain();
    ganho.gain.setValueAtTime(0.0001, ctx.currentTime);
    ganho.gain.exponentialRampToValueAtTime(0.12, ctx.currentTime + 1.5);
    // Ondulação lenta do volume (as "ondas")
    const lfo = ctx.createOscillator();
    const profundidade = ctx.createGain();
    lfo.frequency.value = 0.15;
    profundidade.gain.value = 0.04;
    lfo.connect(profundidade).connect(ganho.gain);
    fonte.connect(filtro).connect(ganho).connect(mestre);
    fonte.start();
    lfo.start();

    return () => {
        const agora = ctx.currentTime;
        ganho.gain.cancelScheduledValues(agora);
        ganho.gain.setTargetAtTime(0.0001, agora, 0.3);
        fonte.stop(agora + 1.2);
        lfo.stop(agora + 1.2);
    };
}

// ---------- Trilhas (composições originais, 1 nota por colcheia; 0 = pausa) ----------
const MUSICAS = {
    corrida: {
        bpm: 150,
        melodia: [69, 0, 72, 76, 74, 72, 69, 0, 67, 0, 69, 72, 71, 0, 67, 0, 69, 0, 72, 76, 79, 76, 74, 72, 74, 0, 72, 71, 69, 0, 0, 0],
        baixo: [45, 0, 45, 0, 41, 0, 41, 0, 43, 0, 43, 0, 40, 0, 40, 0, 45, 0, 45, 0, 41, 0, 41, 0, 43, 0, 43, 0, 45, 0, 45, 0],
    },
    mira: {
        bpm: 128,
        melodia: [64, 0, 0, 67, 0, 0, 71, 0, 72, 0, 71, 0, 67, 0, 64, 0, 62, 0, 0, 66, 0, 0, 69, 0, 71, 0, 69, 0, 66, 0, 62, 0],
        baixo: [40, 40, 0, 40, 40, 0, 40, 0, 36, 36, 0, 36, 36, 0, 36, 0, 38, 38, 0, 38, 38, 0, 38, 0, 35, 35, 0, 35, 35, 0, 35, 0],
    },
    pong: {
        bpm: 140,
        melodia: [72, 0, 79, 0, 76, 0, 79, 0, 74, 0, 81, 0, 77, 0, 81, 0, 72, 0, 79, 0, 76, 0, 84, 0, 83, 0, 79, 0, 74, 0, 0, 0],
        baixo: [48, 0, 0, 48, 0, 0, 55, 0, 50, 0, 0, 50, 0, 0, 57, 0, 48, 0, 0, 48, 0, 0, 55, 0, 43, 0, 0, 43, 0, 0, 50, 0],
    },
    calma: {
        bpm: 76,
        melodia: [72, 0, 76, 0, 79, 0, 76, 0, 74, 0, 77, 0, 81, 0, 77, 0, 72, 0, 76, 0, 79, 0, 84, 0, 83, 0, 79, 0, 76, 0, 74, 0],
        baixo: [48, 0, 0, 0, 0, 0, 0, 0, 50, 0, 0, 0, 0, 0, 0, 0, 45, 0, 0, 0, 0, 0, 0, 0, 43, 0, 0, 0, 0, 0, 0, 0],
    },
};

/**
 * Toca uma trilha em ciclo. Agenda as notas um pouco à frente (técnica do
 * "lookahead"), para o ritmo não falhar quando a página está ocupada.
 */
export function musica(nome) {
    const ctx = audio();
    const faixa = MUSICAS[nome];
    if (!ctx || !faixa) return () => {};

    const passo = 60 / faixa.bpm / 2; // colcheia
    let indice = 0;
    let proxima = ctx.currentTime + 0.1;
    const lento = nome === 'calma';

    const agendar = () => {
        while (proxima < ctx.currentTime + 0.25) {
            if (ligado) {
                const m = faixa.melodia[indice % faixa.melodia.length];
                const b = faixa.baixo[indice % faixa.baixo.length];
                if (m) tocar(hz(m), proxima, passo * (lento ? 1.8 : 0.9), { tipo: lento ? 'triangle' : 'square', volume: lento ? 0.05 : 0.035 });
                if (b) tocar(hz(b), proxima, passo * (lento ? 6 : 0.9), { tipo: 'triangle', volume: 0.08 });
            }
            indice++;
            proxima += passo;
        }
    };

    const temporizador = setInterval(agendar, 50);
    agendar();

    return () => clearInterval(temporizador);
}

// ---------- Botões de som ----------
function atualizarBotoes() {
    document.querySelectorAll('[data-som]').forEach((botao) => {
        botao.setAttribute('aria-pressed', String(!ligado));
        botao.setAttribute('aria-label', ligado ? 'Desligar o som' : 'Ligar o som');
        botao.title = ligado ? 'Desligar o som' : 'Ligar o som';
        botao.querySelector('[data-som-ligado]')?.toggleAttribute('hidden', !ligado);
        botao.querySelector('[data-som-desligado]')?.toggleAttribute('hidden', ligado);
    });
}

export function iniciarBotoesSom() {
    document.querySelectorAll('[data-som]').forEach((botao) => botao.addEventListener('click', alternarSom));
    atualizarBotoes();
}
