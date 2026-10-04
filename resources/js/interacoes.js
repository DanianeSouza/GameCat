/**
 * Pequenas animações de resposta ao que a pessoa faz:
 *
 *  - [data-contar="123"]: o número sobe de 0 até ao valor quando aparece no
 *    ecrã (também com decimais, ex.: "4.2"). O valor final já está no HTML,
 *    por isso sem JavaScript, ou com "reduzir movimento", vê-se logo.
 *  - form[data-favorito]: o botão "Favorito" envia por fetch (sem recarregar)
 *    e o coração "explode" em partículas ao adicionar.
 *  - Estrelas do formulário de review: ao escolher, acendem uma a uma.
 */
import { reduzirMovimento } from './utilidades.js';

// ---------- Números a contar ----------

function animarNumero(elemento) {
    const final = parseFloat(elemento.dataset.contar);
    if (Number.isNaN(final)) return;

    const casas = (elemento.dataset.contar.split('.')[1] || '').length;
    const formatar = (valor) => valor.toLocaleString('pt-PT', { minimumFractionDigits: casas, maximumFractionDigits: casas });
    const duracao = Math.min(1600, 600 + final * 4); // números maiores contam um pouco mais
    const inicio = performance.now();

    const passo = (agora) => {
        const t = Math.min(1, (agora - inicio) / duracao);
        const suave = 1 - Math.pow(1 - t, 3); // começa rápido e abranda no fim
        elemento.textContent = formatar(final * suave);
        if (t < 1) requestAnimationFrame(passo);
    };
    requestAnimationFrame(passo);
}

function iniciarContadores() {
    const numeros = document.querySelectorAll('[data-contar]');
    if (!numeros.length || reduzirMovimento() || !('IntersectionObserver' in window)) return;

    const observador = new IntersectionObserver((entradas) => {
        entradas.forEach((entrada) => {
            if (!entrada.isIntersecting) return;
            observador.unobserve(entrada.target);
            animarNumero(entrada.target);
        });
    }, { threshold: 0.4 });

    numeros.forEach((numero) => observador.observe(numero));
}

// ---------- Favorito ----------

function explodirCoracao(alvo) {
    if (reduzirMovimento()) return;

    const CORES = ['#ff5252', '#ff3ec9', '#4d8dff', '#ffd54f'];
    for (let i = 0; i < 12; i++) {
        const particula = document.createElement('span');
        const angulo = (Math.PI * 2 * i) / 12;
        const distancia = 22 + Math.random() * 14;
        particula.className = 'favorito__particula';
        particula.style.setProperty('--x', `${Math.cos(angulo) * distancia}px`);
        particula.style.setProperty('--y', `${Math.sin(angulo) * distancia}px`);
        particula.style.background = CORES[i % CORES.length];
        particula.setAttribute('aria-hidden', 'true');
        alvo.append(particula);
        particula.addEventListener('animationend', () => particula.remove());
    }
}

function iniciarFavoritos() {
    document.querySelectorAll('form[data-favorito]').forEach((formulario) => {
        const botao = formulario.querySelector('button');
        const texto = formulario.querySelector('[data-favorito-texto]');
        const aviso = formulario.querySelector('[data-favorito-aviso]');
        const coracao = formulario.querySelector('.favorito__coracao');

        formulario.addEventListener('submit', async (evento) => {
            evento.preventDefault();
            botao.disabled = true;

            try {
                const resposta = await fetch(formulario.action, {
                    method: 'POST',
                    headers: { Accept: 'application/json', 'X-CSRF-TOKEN': formulario.querySelector('[name=_token]').value },
                });
                if (!resposta.ok) throw new Error(resposta.status);
                const { favorito, mensagem } = await resposta.json();

                botao.classList.toggle('is-favorito', favorito);
                botao.setAttribute('aria-pressed', String(favorito));
                texto.textContent = favorito ? 'Nos favoritos' : 'Adicionar aos favoritos';
                aviso.textContent = mensagem;
                if (favorito) {
                    botao.classList.remove('is-batida');
                    void botao.offsetWidth; // reinicia a animação se clicar várias vezes
                    botao.classList.add('is-batida');
                    explodirCoracao(coracao);
                }
            } catch {
                formulario.submit(); // sem rede/erro: envia da forma normal
            } finally {
                botao.disabled = false;
            }
        });
    });
}

// ---------- Estrelas ----------

function iniciarEstrelas() {
    document.querySelectorAll('.rating-input').forEach((grupo) => {
        grupo.addEventListener('change', (evento) => {
            if (reduzirMovimento()) return;
            const escolhida = parseInt(evento.target.value, 10);

            grupo.querySelectorAll('label').forEach((rotulo) => {
                const valor = parseInt(grupo.querySelector(`#${rotulo.htmlFor}`).value, 10);
                rotulo.classList.remove('is-acender');
                if (valor <= escolhida) {
                    rotulo.style.setProperty('--ordem', valor - 1);
                    void rotulo.offsetWidth;
                    rotulo.classList.add('is-acender');
                }
            });
        });
    });
}

/**
 * "Confirmar password": diz logo, enquanto se escreve, se as duas passwords
 * são iguais (o servidor volta a verificar, isto é só ajuda).
 * <input data-confirmar="#password"> + <p data-confirmar-aviso> no mesmo form.
 */
function iniciarConfirmacaoPassword() {
    document.querySelectorAll('[data-confirmar]').forEach((confirmacao) => {
        const original = document.querySelector(confirmacao.dataset.confirmar);
        const aviso = confirmacao.form?.querySelector('[data-confirmar-aviso]');
        if (!original) return;

        const verificar = () => {
            const iguais = confirmacao.value === original.value;
            confirmacao.setCustomValidity(confirmacao.value && !iguais ? 'As duas passwords não são iguais.' : '');
            if (!aviso) return;
            if (!confirmacao.value) {
                aviso.textContent = '';
            } else {
                aviso.textContent = iguais ? '✓ As passwords coincidem.' : 'As duas passwords não são iguais.';
                aviso.classList.toggle('text-cyan', iguais);
                aviso.classList.toggle('text-danger', !iguais);
            }
        };
        confirmacao.addEventListener('input', verificar);
        original.addEventListener('input', verificar);
    });
}

/**
 * Separadores (role="tablist"): mostra um painel de cada vez.
 * Setas ← → e Home/End mudam de separador (padrão WAI-ARIA "Tabs").
 */
function iniciarSeparadores() {
    document.querySelectorAll('[data-separadores]').forEach((grupo) => {
        const separadores = [...grupo.querySelectorAll('[role="tab"]')];

        const escolher = (separador, focar = false) => {
            separadores.forEach((outro) => {
                const ativo = outro === separador;
                outro.setAttribute('aria-selected', String(ativo));
                outro.tabIndex = ativo ? 0 : -1;
                document.getElementById(outro.getAttribute('aria-controls')).hidden = !ativo;
            });
            if (focar) separador.focus();
        };

        separadores.forEach((separador, i) => {
            separador.addEventListener('click', () => escolher(separador));
            separador.addEventListener('keydown', (evento) => {
                const mapa = { ArrowRight: i + 1, ArrowLeft: i - 1, Home: 0, End: separadores.length - 1 };
                if (!(evento.key in mapa)) return;
                evento.preventDefault();
                escolher(separadores[(mapa[evento.key] + separadores.length) % separadores.length], true);
            });
        });
    });
}

export function iniciarInteracoes() {
    iniciarSeparadores();
    iniciarConfirmacaoPassword();
    iniciarContadores();
    iniciarFavoritos();
    iniciarEstrelas();
}
