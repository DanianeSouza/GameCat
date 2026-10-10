/**
 * Confirmação do email sem separadores repetidos.
 *
 * O link do email abre sempre um separador novo (é o programa de email que
 * decide). Para não ficarem dois separadores do GameCat abertos:
 *
 *  - a página "Verifica o teu email" fica à escuta. Quando o link é aberto
 *    neste browser, recebe o aviso pelo BroadcastChannel e passa logo para
 *    a conta; se for aberto noutro browser ou no telemóvel, descobre-o ao
 *    perguntar ao servidor (GET /email/estado) de 5 em 5 segundos;
 *  - a página "Email confirmado" (o separador novo) envia o aviso. Se o
 *    outro separador responder, tenta fechar-se; se o browser não deixar,
 *    diz que já pode ser fechado. Se ninguém responder, segue para a conta.
 */

const CANAL = 'gamecat-conta';
const ESPERA_RESPOSTA_MS = 600;
const INTERVALO_ESTADO_MS = 5000;

function abrirCanal() {
    try {
        return 'BroadcastChannel' in window ? new BroadcastChannel(CANAL) : null;
    } catch {
        return null;
    }
}

function aguardarVerificacao(elemento) {
    const { destino, estado } = elemento.dataset;
    let concluido = false;
    const seguir = () => {
        if (concluido) return;
        concluido = true;
        window.location.assign(destino);
    };

    const canal = abrirCanal();
    canal?.addEventListener('message', ({ data }) => {
        if (data?.tipo !== 'email-verificado') return;
        canal.postMessage({ tipo: 'recebido' });
        seguir();
    });

    const perguntar = async () => {
        if (concluido || document.hidden) return;
        try {
            const resposta = await fetch(estado, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            if (resposta.ok && (await resposta.json()).verificado) seguir();
        } catch {
            // Sem rede: tenta outra vez na próxima volta
        }
    };
    window.setInterval(perguntar, INTERVALO_ESTADO_MS);
    document.addEventListener('visibilitychange', perguntar);
}

function anunciarConfirmacao(elemento) {
    const { destino } = elemento.dataset;
    const canal = abrirCanal();
    if (!canal) {
        window.location.replace(destino);
        return;
    }

    let respondeu = false;
    canal.addEventListener('message', ({ data }) => {
        if (data?.tipo === 'recebido') respondeu = true;
    });
    canal.postMessage({ tipo: 'email-verificado' });

    window.setTimeout(() => {
        canal.close();
        if (!respondeu) {
            window.location.replace(destino);
            return;
        }
        // Os browsers só deixam fechar separadores em alguns casos
        window.close();
        elemento.querySelector('[data-texto-a-abrir]')?.setAttribute('hidden', '');
        elemento.querySelector('[data-outro-separador]')?.removeAttribute('hidden');
    }, ESPERA_RESPOSTA_MS);
}

export function iniciarSeparadores() {
    const aguarda = document.querySelector('[data-aguarda-verificacao]');
    if (aguarda) aguardarVerificacao(aguarda);

    const confirmado = document.querySelector('[data-email-confirmado]');
    if (confirmado) anunciarConfirmacao(confirmado);
}
