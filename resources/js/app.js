/**
 * JavaScript base de todas as páginas.
 *
 * - Carrega as fontes do design (self-hosted, sem Google Fonts).
 * - Desenha os ícones Lucide: nas views basta escrever
 *   <i data-lucide="gamepad-2" class="h-5 w-5"></i>.
 * - Menu mobile (abrir/fechar).
 * - Fecha as mensagens de sucesso (flash).
 * - Botões "Partilhar" (Web Share API, com cópia do link como alternativa).
 * - Animações WebGL da Originkit (ver animacoes.js), carregadas só onde existem.
 * - Ecrã de carregamento com o Gyro Loader (ver carregamento.js).
 * - Entradas ao fazer scroll, imagens com fade e a montra (ver movimento.js).
 * - Pesquisa rápida com Ctrl+K (ver pesquisa.js).
 * - Números a contar, favorito e estrelas animados (ver interacoes.js).
 * - Navegação gaveta/rail (ver navegacao.js) e listas contínuas (ver lista-continua.js).
 */
import '@fontsource-variable/plus-jakarta-sans';
import '@fontsource-variable/bricolage-grotesque';
import '@fontsource-variable/pixelify-sans';
import { iniciarAnimacoes } from './animacoes.js';
import { iniciarCarregamento } from './carregamento.js';
import { iniciarMovimento } from './movimento.js';
import { iniciarPesquisaRapida } from './pesquisa.js';
import { iniciarGalerias } from './galeria.js';
import { iniciarTraducao } from './traducao.js';
import { iniciarRankings } from './ranking.js';
import { iniciarGraficoReviews } from './grafico-reviews.js';
import { iniciarBotoesSom } from './cenas/som.js';
import { iniciarInteracoes } from './interacoes.js';
import { iniciarNavegacao } from './navegacao.js';
import { iniciarListasContinuas } from './lista-continua.js';
import { prepararImagensSuaves } from './movimento.js';

import {
    createIcons,
    ArrowLeft,
    ArrowRight,
    Award,
    Bell,
    Building,
    CalendarDays,
    Camera,
    Check,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    CircleAlert,
    CircleCheck,
    Download,
    ExternalLink,
    Eye,
    FileCode,
    FileText,
    Flag,
    Funnel,
    Gamepad2,
    GitCompare,
    Heart,
    House,
    Image,
    ImagePlus,
    Key,
    KeyRound,
    LayoutDashboard,
    Link,
    Lock,
    LogIn,
    LogOut,
    Mail,
    MapPin,
    Menu,
    MessageSquare,
    Monitor,
    Plus,
    Reply,
    ScrollText,
    Search,
    Settings,
    Share2,
    Shield,
    ShieldAlert,
    Smartphone,
    SquarePen,
    Star,
    Trash,
    TrendingDown,
    TrendingUp,
    Trophy,
    User,
    UserCheck,
    UserPlus,
    UserRound,
    Users,
    X,
    Hourglass,
    ServerCrash,
    ShieldX,
    TimerReset,
    Wrench,
    ChartColumn,
    CornerDownLeft,
    SearchX,
    Pause,
    Play,
    Globe,
    Layers,
    Briefcase,
    Joystick,
    ArrowUp,
    Cat,
    CircleDot,
    Clapperboard,
    Coffee,
    Droplets,
    GitCompareArrows,
    History,
    Languages,
    MailCheck,
    Maximize2,
    MousePointerClick,
    Send,
    ShoppingBag,
    Sparkles,
    Flame,
    Feather,
    HardDrive,
    Gift,
    Handshake,
    Swords,
    Crosshair,
    Flower2,
    Volume2,
    VolumeX,
    Pin,
} from 'lucide';

const icones = {
    ArrowLeft,
    ArrowRight,
    Award,
    Bell,
    Building,
    CalendarDays,
    Camera,
    Check,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    CircleAlert,
    CircleCheck,
    Download,
    ExternalLink,
    Eye,
    FileCode,
    FileText,
    Flag,
    Funnel,
    Gamepad2,
    GitCompare,
    Heart,
    House,
    Image,
    ImagePlus,
    Key,
    KeyRound,
    LayoutDashboard,
    Link,
    Lock,
    LogIn,
    LogOut,
    Mail,
    MapPin,
    Menu,
    MessageSquare,
    Monitor,
    Plus,
    Reply,
    ScrollText,
    Search,
    Settings,
    Share2,
    Shield,
    ShieldAlert,
    Smartphone,
    SquarePen,
    Star,
    Trash,
    TrendingDown,
    TrendingUp,
    Trophy,
    User,
    UserCheck,
    UserPlus,
    UserRound,
    Users,
    X,
    Hourglass,
    ServerCrash,
    ShieldX,
    TimerReset,
    Wrench,
    ChartColumn,
    CornerDownLeft,
    SearchX,
    Pause,
    Play,
    Globe,
    Layers,
    Briefcase,
    Joystick,
    ArrowUp,
    Cat,
    CircleDot,
    Clapperboard,
    Coffee,
    Droplets,
    GitCompareArrows,
    History,
    Languages,
    MailCheck,
    Maximize2,
    MousePointerClick,
    Send,
    ShoppingBag,
    Sparkles,
    Flame,
    Feather,
    HardDrive,
    Gift,
    Handshake,
    Swords,
    Crosshair,
    Flower2,
    Volume2,
    VolumeX,
    Pin,
};

function desenharIcones() {
    createIcons({
        icons: icones,
        attrs: { 'aria-hidden': 'true', 'stroke-width': 2 },
    });
}

// Exposto para scripts de páginas que acrescentam ícones depois de carregar
window.desenharIcones = desenharIcones;

function iniciarMenuMobile() {
    const botao = document.querySelector('[data-menu-toggle]');
    const menu = document.getElementById('menu-mobile');
    if (!botao || !menu) return;

    const definirEstado = (aberto) => {
        menu.hidden = !aberto;
        botao.setAttribute('aria-expanded', String(aberto));
        botao.querySelector('[data-icon-open]')?.toggleAttribute('hidden', aberto);
        botao.querySelector('[data-icon-close]')?.toggleAttribute('hidden', !aberto);
        document.body.classList.toggle('overflow-hidden', aberto);
    };

    botao.addEventListener('click', () => definirEstado(menu.hidden));

    document.addEventListener('keydown', (evento) => {
        if (evento.key === 'Escape' && !menu.hidden) definirEstado(false);
    });

    // Se o ecrã passar a desktop com o menu aberto, fecha-o
    window.matchMedia('(min-width: 1024px)').addEventListener('change', (mq) => {
        if (mq.matches) definirEstado(false);
    });
}

function iniciarFlash() {
    document.querySelectorAll('[data-flash-close]').forEach((botao) => {
        botao.addEventListener('click', () => botao.closest('[data-flash]')?.remove());
    });
}

/**
 * Botões com data-share-url: usa a partilha nativa do sistema (telemóvel)
 * quando existe; caso contrário copia o link para a área de transferência
 * e mostra "Link copiado" durante uns segundos.
 */
function iniciarPartilha() {
    document.querySelectorAll('[data-share-url]').forEach((botao) => {
        botao.addEventListener('click', async () => {
            const url = botao.dataset.shareUrl;
            const titulo = botao.dataset.shareTitle || document.title;
            const rotulo = botao.querySelector('[data-share-label]');
            const textoOriginal = rotulo?.textContent;

            if (navigator.share) {
                try {
                    await navigator.share({ title: titulo, url });
                    return;
                } catch (erro) {
                    if (erro.name === 'AbortError') return;
                }
            }

            try {
                await navigator.clipboard.writeText(url);
                if (rotulo) {
                    rotulo.textContent = 'Link copiado';
                    setTimeout(() => (rotulo.textContent = textoOriginal), 2000);
                }
            } catch {
                window.prompt('Copia este link:', url);
            }
        });
    });
}

/**
 * Pré-visualização de imagens escolhidas num <input type="file"> com
 * data-preview="#id-da-img": mostra logo a imagem antes de guardar.
 */
function iniciarPreviewUpload() {
    document.querySelectorAll('input[type="file"][data-preview]').forEach((input) => {
        input.addEventListener('change', () => {
            const destino = document.querySelector(input.dataset.preview);
            const ficheiro = input.files?.[0];
            if (!destino || !ficheiro || !ficheiro.type.startsWith('image/')) return;

            destino.src = URL.createObjectURL(ficheiro);
            destino.hidden = false;
            input.closest('.upload-box')?.querySelector('[data-upload-placeholder]')?.setAttribute('hidden', '');
        });
    });
}

/**
 * Botões com data-toggle="#id": mostram/escondem esse elemento
 * (ex.: painel de filtros da lista de jogos).
 */
function iniciarAlternadores() {
    document.querySelectorAll('[data-toggle]').forEach((botao) => {
        const alvo = document.querySelector(botao.dataset.toggle);
        if (!alvo) return;

        botao.setAttribute('aria-expanded', String(!alvo.hidden));
        botao.addEventListener('click', () => {
            alvo.hidden = !alvo.hidden;
            botao.setAttribute('aria-expanded', String(!alvo.hidden));
        });
    });
}

/**
 * Pesquisa instantânea numa tabela: <input data-filter-rows="#tbody-id">
 * esconde as linhas cujo texto não contém o que foi escrito.
 */
function iniciarFiltrosDeTabela() {
    document.querySelectorAll('input[data-filter-rows]').forEach((input) => {
        const corpo = document.querySelector(input.dataset.filterRows);
        if (!corpo) return;
        const semResultados = document.querySelector(input.dataset.filterEmpty || '');

        input.addEventListener('input', () => {
            const termo = input.value.trim().toLocaleLowerCase('pt');
            let visiveis = 0;

            corpo.querySelectorAll('tr[data-filter-text]').forEach((linha) => {
                const corresponde = linha.dataset.filterText.toLocaleLowerCase('pt').includes(termo);
                linha.hidden = !corresponde;
                if (corresponde) visiveis++;
            });

            if (semResultados) semResultados.hidden = visiveis > 0;
        });
    });
}

/** Fecha os menus <details data-dropdown> ao clicar fora ou carregar em Esc. */
function iniciarMenusSuspensos() {
    const fecharTodos = (exceto) => {
        document.querySelectorAll('details[data-dropdown][open]').forEach((menu) => {
            if (menu !== exceto) menu.removeAttribute('open');
        });
    };

    document.addEventListener('click', (evento) => {
        fecharTodos(evento.target.closest('details[data-dropdown]'));
    });

    document.addEventListener('keydown', (evento) => {
        if (evento.key === 'Escape') fecharTodos(null);
    });
}

/**
 * Comparador do catálogo: conta os jogos escolhidos ([data-comparar]),
 * mostra a barra flutuante e impede escolher mais do que o máximo (4).
 */
function iniciarComparador() {
    const barra = document.querySelector('[data-barra-comparar]');
    if (!barra) return;

    const MAXIMO = 4;
    const total = barra.querySelector('[data-total-comparar]');
    // Lidas sempre de novo: a lista contínua acrescenta cartões depois de carregar
    const caixas = () => [...document.querySelectorAll('input[data-comparar]')];

    const atualizar = () => {
        const todas = caixas();
        const escolhidas = todas.filter((caixa) => caixa.checked).length;
        total.textContent = escolhidas;
        barra.classList.toggle('is-visivel', escolhidas > 0);
        barra.toggleAttribute('inert', escolhidas === 0);
        // Chegou ao máximo: as restantes ficam desativadas
        todas.forEach((caixa) => (caixa.disabled = !caixa.checked && escolhidas >= MAXIMO));
    };

    document.addEventListener('change', (evento) => {
        if (evento.target.matches?.('input[data-comparar]')) atualizar();
    });
    document.addEventListener('gamecat:conteudo', atualizar);
    barra.querySelector('[data-limpar-comparar]')?.addEventListener('click', () => {
        caixas().forEach((caixa) => (caixa.checked = false));
        atualizar();
    });
    atualizar(); // o browser pode ter mantido caixas marcadas ao voltar atrás
}

/**
 * Formulários com data-confirmar-envio="Pergunta?": pedem confirmação antes
 * de enviar. Substitui o onsubmit="return confirm(...)", que a
 * Content-Security-Policy bloqueia. Corre na fase de captura, antes dos
 * outros ouvintes (envio por fetch, ecrã de carregamento).
 */
function iniciarConfirmacoes() {
    document.addEventListener('submit', (evento) => {
        const pergunta = evento.target.dataset?.confirmarEnvio;
        if (pergunta && !window.confirm(pergunta)) {
            evento.preventDefault();
            evento.stopImmediatePropagation();
        }
    }, true);

    // Botões que trocam um bloco por outro (ex.: código da app <-> código de recuperação no 2FA)
    document.addEventListener('click', (evento) => {
        const botao = evento.target.closest('[data-mostrar-bloco]');
        if (!botao) return;
        document.getElementById(botao.dataset.esconderBloco)?.setAttribute('hidden', '');
        document.getElementById(botao.dataset.mostrarBloco)?.removeAttribute('hidden');
        document.getElementById(botao.dataset.focar)?.focus();
    });
}

/** Selects com data-submeter-ao-mudar enviam o formulário logo que mudam (ex.: ordenação). */
function iniciarSubmeterAoMudar() {
    document.querySelectorAll('[data-submeter-ao-mudar]').forEach((campo) => {
        campo.addEventListener('change', () => campo.form?.requestSubmit());
    });
}

// Logo à partida (antes do DOMContentLoaded), para nenhum envio escapar à confirmação
iniciarConfirmacoes();

document.addEventListener('DOMContentLoaded', () => {
    iniciarMovimento();
    desenharIcones();
    iniciarAlternadores();
    iniciarFiltrosDeTabela();
    iniciarMenusSuspensos();
    iniciarMenuMobile();
    iniciarFlash();
    iniciarPartilha();
    iniciarPreviewUpload();
    iniciarPesquisaRapida();
    iniciarComparador();
    iniciarInteracoes();
    iniciarGalerias();
    iniciarTraducao();
    iniciarRankings();
    iniciarGraficoReviews();
    iniciarBotoesSom();
    iniciarSubmeterAoMudar();
    iniciarAnimacoes();
    iniciarCarregamento();
    iniciarNavegacao();
    iniciarListasContinuas();
});

// Conteúdo acrescentado depois de carregar (ex.: "Mostrar mais" nas listas)
document.addEventListener('gamecat:conteudo', (evento) => {
    desenharIcones();
    prepararImagensSuaves(evento.detail?.elementos);
});
