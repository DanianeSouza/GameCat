/**
 * Tradução automática das descrições dos jogos para o idioma do browser.
 *
 * As descrições da RAWG vêm quase sempre em inglês. Em vez de pagar uma API
 * de tradução, usa-se o tradutor que o próprio Chrome traz (Translator API,
 * Chrome 138+): corre no dispositivo, é gratuito e o texto não sai do
 * computador do visitante.
 *
 *  - Modelo já instalado no Chrome: traduz logo ao abrir a página.
 *  - Modelo por descarregar: mostra "Traduzir para ..." (o Chrome só deixa
 *    descarregar depois de um clique) com a percentagem do download.
 *  - Browser sem esta API (Firefox, Safari, Chrome antigo): mostra um link
 *    para abrir o texto no Google Tradutor.
 *
 * Marcação: <div data-traduzir lang="en"> com um <p> por parágrafo, e uma
 * barra vazia [data-traducao-barra] onde aparecem os botões.
 */

const nomeIdioma = (codigo) => {
    try {
        return new Intl.DisplayNames(['pt'], { type: 'language' }).of(codigo) || codigo;
    } catch {
        return codigo;
    }
};

/** Idioma principal do browser, ex.: "pt-PT" → "pt". */
const idiomaDoBrowser = () => (navigator.languages?.[0] || navigator.language || 'pt').split('-')[0].toLowerCase();

function criarBotao(texto, aoClicar) {
    const botao = document.createElement('button');
    botao.type = 'button';
    botao.className = 'inline-flex items-center gap-1 rounded-md px-2 py-1 font-semibold text-primary hover:bg-primary/10';
    botao.textContent = texto;
    botao.addEventListener('click', aoClicar);
    return botao;
}

export async function iniciarTraducao() {
    const texto = document.querySelector('[data-traduzir]');
    const barra = document.querySelector('[data-traducao-barra]');
    if (!texto || !barra) return;

    const paragrafos = [...texto.querySelectorAll('p')];
    const originais = paragrafos.map((p) => p.textContent);
    let origem = (texto.lang || 'en').split('-')[0];
    const destino = idiomaDoBrowser();

    // Com o detetor de idioma do Chrome, confirma de que língua é o texto
    if ('LanguageDetector' in self) {
        try {
            if ((await LanguageDetector.availability()) === 'available') {
                const detetor = await LanguageDetector.create();
                const [melhor] = await detetor.detect(originais.join('\n').slice(0, 2000));
                if (melhor && melhor.confidence > 0.6) origem = melhor.detectedLanguage.split('-')[0];
            }
        } catch {
            /* fica o idioma indicado pelo servidor */
        }
    }

    if (origem === destino) return; // já está no idioma do visitante

    let traducoes = null;
    let aMostrarTraducao = false;

    const mostrarBarra = (...elementos) => {
        barra.replaceChildren(...elementos);
        barra.hidden = false;
    };

    const icone = (nome) => {
        const i = document.createElement('i');
        i.dataset.lucide = nome;
        i.className = 'h-3.5 w-3.5';
        return i;
    };

    const aplicar = (comTraducao) => {
        aMostrarTraducao = comTraducao;
        paragrafos.forEach((p, i) => (p.textContent = comTraducao ? traducoes[i] : originais[i]));
        texto.lang = comTraducao ? destino : origem;

        const info = document.createElement('span');
        info.className = 'inline-flex items-center gap-1.5';
        info.append(icone('languages'), comTraducao
            ? `Traduzido automaticamente do ${nomeIdioma(origem)}`
            : `Original em ${nomeIdioma(origem)}`);
        mostrarBarra(info, criarBotao(comTraducao ? 'Ver original' : `Ver em ${nomeIdioma(destino)}`, () => aplicar(!aMostrarTraducao)));
        window.desenharIcones?.();
    };

    const traduzirCom = async (tradutor) => {
        texto.classList.add('is-a-traduzir');
        try {
            traducoes = [];
            for (const original of originais) {
                traducoes.push(original.trim() ? await tradutor.translate(original) : original);
            }
            aplicar(true);
        } finally {
            texto.classList.remove('is-a-traduzir');
        }
    };

    // ---------- Browser sem tradutor integrado: link para o Google Tradutor ----------
    const mostrarAlternativa = () => {
        const link = document.createElement('a');
        link.href = `https://translate.google.com/?sl=${origem}&tl=${destino}&op=translate&text=${encodeURIComponent(originais.join('\n\n').slice(0, 4500))}`;
        link.target = '_blank';
        link.rel = 'noopener noreferrer';
        link.className = 'inline-flex items-center gap-1 rounded-md px-2 py-1 font-semibold text-primary hover:bg-primary/10';
        link.append(icone('languages'), `Traduzir para ${nomeIdioma(destino)}`, icone('external-link'));
        mostrarBarra(`Original em ${nomeIdioma(origem)}`, link);
        window.desenharIcones?.();
    };

    if (!('Translator' in self)) {
        mostrarAlternativa();
        return;
    }

    const opcoes = { sourceLanguage: origem, targetLanguage: destino };
    let disponibilidade;
    try {
        disponibilidade = await Translator.availability(opcoes);
    } catch {
        disponibilidade = 'unavailable';
    }

    if (disponibilidade === 'unavailable') {
        mostrarAlternativa();
        return;
    }

    if (disponibilidade === 'available') {
        try {
            await traduzirCom(await Translator.create(opcoes));
        } catch {
            mostrarAlternativa();
        }
        return;
    }

    // Modelo por descarregar: o Chrome exige um clique antes do download
    const progresso = document.createElement('span');
    const botao = criarBotao(`Traduzir para ${nomeIdioma(destino)}`, async () => {
        botao.disabled = true;
        progresso.textContent = 'A preparar o tradutor...';
        try {
            const tradutor = await Translator.create({
                ...opcoes,
                monitor(m) {
                    m.addEventListener('downloadprogress', (e) => {
                        progresso.textContent = `A descarregar o tradutor... ${Math.round(e.loaded * 100)}%`;
                    });
                },
            });
            await traduzirCom(tradutor);
        } catch {
            mostrarAlternativa();
        }
    });
    botao.prepend(icone('languages'));
    mostrarBarra(`Original em ${nomeIdioma(origem)}`, botao, progresso);
    window.desenharIcones?.();
}
