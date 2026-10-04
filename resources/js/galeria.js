/**
 * Página do jogo (e outras filas de cartões):
 *
 *  - Carrosséis [data-carrossel]: fila sem barra de scroll, com setas ‹ ›
 *    que avançam uma "página". As setas desaparecem nas pontas e quando não
 *    há nada para deslizar. Continua a dar para arrastar no telemóvel.
 *  - Galeria [data-galeria]: imagem grande com setas e miniaturas; clicar
 *    na imagem abre o ecrã inteiro (zoom). Teclado: ← → mudam de imagem.
 *  - Ecrã inteiro [data-lightbox]: <dialog> com setas, ← → e Esc; clicar
 *    na imagem aproxima 2x no ponto clicado.
 *  - Trailers [data-trailers]: trocar o vídeo do leitor.
 *  - Descrição [data-descricao]: "Ler mais" só aparece se o texto for longo.
 */

// ---------- Carrossel com setas ----------

function iniciarCarrosseis() {
    document.querySelectorAll('[data-carrossel]').forEach((carrossel) => {
        const pista = carrossel.querySelector('[data-carrossel-pista]');
        const anterior = carrossel.querySelector('[data-carrossel-anterior]');
        const seguinte = carrossel.querySelector('[data-carrossel-seguinte]');
        if (!pista || !anterior || !seguinte) return;

        const atualizar = () => {
            const maximo = pista.scrollWidth - pista.clientWidth;
            carrossel.classList.toggle('is-estatico', maximo <= 4);
            anterior.disabled = pista.scrollLeft <= 4;
            seguinte.disabled = pista.scrollLeft >= maximo - 4;
        };

        const passo = () => Math.max(pista.clientWidth * 0.85, 200);
        anterior.addEventListener('click', () => pista.scrollBy({ left: -passo() }));
        seguinte.addEventListener('click', () => pista.scrollBy({ left: passo() }));
        pista.addEventListener('scroll', atualizar, { passive: true });
        new ResizeObserver(atualizar).observe(pista);
        atualizar();
    });
}

// ---------- Galeria ----------

function iniciarGaleria() {
    const galeria = document.querySelector('[data-galeria]');
    if (!galeria) return;

    const slides = [...galeria.querySelectorAll('[data-galeria-slide]')];
    const miniaturas = [...galeria.querySelectorAll('[data-galeria-miniatura]')];
    const numero = galeria.querySelector('[data-galeria-numero]');
    let atual = 0;

    const mostrar = (indice) => {
        atual = (indice + slides.length) % slides.length;
        slides.forEach((slide, i) => {
            const ativo = i === atual;
            slide.hidden = !ativo;
            slide.classList.toggle('is-ativa', ativo);
            // A imagem grande só é descarregada quando é mostrada
            const img = slide.querySelector('img');
            if (ativo && !img.getAttribute('src')) img.src = img.dataset.src;
        });
        miniaturas.forEach((mini, i) => {
            mini.setAttribute('aria-current', String(i === atual));
            if (i === atual) mini.scrollIntoView({ block: 'nearest', inline: 'nearest', behavior: 'smooth' });
        });
        if (numero) numero.textContent = atual + 1;
    };

    galeria.querySelector('[data-galeria-anterior]')?.addEventListener('click', () => mostrar(atual - 1));
    galeria.querySelector('[data-galeria-seguinte]')?.addEventListener('click', () => mostrar(atual + 1));
    miniaturas.forEach((mini) => mini.addEventListener('click', () => mostrar(Number(mini.dataset.galeriaMiniatura))));

    galeria.addEventListener('keydown', (evento) => {
        if (evento.target.closest('input, textarea')) return;
        if (evento.key === 'ArrowLeft') mostrar(atual - 1);
        if (evento.key === 'ArrowRight') mostrar(atual + 1);
    });

    // Deslizar com o dedo no palco
    let inicioX = null;
    const palco = galeria.querySelector('.galeria__palco');
    palco?.addEventListener('touchstart', (e) => (inicioX = e.touches[0].clientX), { passive: true });
    palco?.addEventListener('touchend', (e) => {
        if (inicioX === null) return;
        const diferenca = e.changedTouches[0].clientX - inicioX;
        if (Math.abs(diferenca) > 40) mostrar(atual + (diferenca < 0 ? 1 : -1));
        inicioX = null;
    });

    const lightbox = iniciarLightbox(slides.map((slide) => slide.dataset.grande));
    slides.forEach((slide, i) => slide.addEventListener('click', () => lightbox?.abrir(i, (novo) => mostrar(novo))));
}

// ---------- Ecrã inteiro ----------

function iniciarLightbox(imagens) {
    const dialogo = document.querySelector('[data-lightbox]');
    if (!dialogo || !imagens.length) return null;

    const imagem = dialogo.querySelector('[data-lightbox-imagem]');
    const numero = dialogo.querySelector('[data-lightbox-numero]');
    let atual = 0;
    let aoMudar = null;

    const mostrar = (indice) => {
        atual = (indice + imagens.length) % imagens.length;
        imagem.classList.remove('is-aproximada');
        imagem.src = imagens[atual];
        imagem.alt = `Imagem ${atual + 1} de ${imagens.length}`;
        if (numero) numero.textContent = atual + 1;
        aoMudar?.(atual);
    };

    dialogo.querySelector('[data-lightbox-anterior]')?.addEventListener('click', () => mostrar(atual - 1));
    dialogo.querySelector('[data-lightbox-seguinte]')?.addEventListener('click', () => mostrar(atual + 1));
    dialogo.querySelector('[data-lightbox-fechar]')?.addEventListener('click', () => dialogo.close());

    dialogo.addEventListener('keydown', (evento) => {
        if (evento.key === 'ArrowLeft') mostrar(atual - 1);
        if (evento.key === 'ArrowRight') mostrar(atual + 1);
    });

    // Clicar no fundo fecha; clicar na imagem aproxima no ponto clicado
    dialogo.addEventListener('click', (evento) => {
        if (evento.target === dialogo) dialogo.close();
    });
    imagem.addEventListener('click', (evento) => {
        const caixa = imagem.getBoundingClientRect();
        imagem.style.transformOrigin = `${((evento.clientX - caixa.left) / caixa.width) * 100}% ${((evento.clientY - caixa.top) / caixa.height) * 100}%`;
        imagem.classList.toggle('is-aproximada');
    });

    return {
        abrir(indice, callback) {
            aoMudar = callback;
            mostrar(indice);
            dialogo.showModal();
        },
    };
}

// ---------- Trailers ----------

function iniciarTrailers() {
    const seccao = document.querySelector('[data-trailers]');
    if (!seccao) return;

    const leitor = seccao.querySelector('[data-trailer-leitor]');
    const opcoes = [...seccao.querySelectorAll('[data-trailer]')];

    opcoes.forEach((opcao) => opcao.addEventListener('click', () => {
        opcoes.forEach((outra) => outra.setAttribute('aria-pressed', String(outra === opcao)));
        leitor.pause();
        leitor.poster = opcao.dataset.poster || '';
        leitor.querySelector('source').src = opcao.dataset.trailer;
        leitor.setAttribute('aria-label', `Trailer: ${opcao.dataset.nome}`);
        leitor.load();
        leitor.play().catch(() => {}); // pode ser bloqueado; fica pronto a carregar no play
    }));
}

// ---------- Descrição: "Ler mais" ----------

function iniciarDescricao() {
    const descricao = document.querySelector('[data-descricao]');
    const botao = document.querySelector('[data-descricao-alternar]');
    if (!descricao || !botao) return;

    const verificar = () => {
        const aberta = !descricao.classList.contains('is-recolhida');
        // Só vale a pena o botão se o texto for mais alto do que a caixa recolhida
        botao.hidden = !aberta && descricao.scrollHeight <= descricao.clientHeight + 8;
        if (botao.hidden) descricao.classList.remove('is-recolhida');
    };

    botao.addEventListener('click', () => {
        const abrir = descricao.classList.contains('is-recolhida');
        descricao.classList.toggle('is-recolhida', !abrir);
        botao.setAttribute('aria-expanded', String(abrir));
        botao.querySelector('[data-rotulo]').textContent = abrir ? 'Ler menos' : 'Ler mais';
        botao.querySelector('svg, i')?.classList.toggle('rotate-180', abrir);
    });

    verificar();
}

export function iniciarGalerias() {
    iniciarCarrosseis();
    iniciarGaleria();
    iniciarTrailers();
    iniciarDescricao();
}
