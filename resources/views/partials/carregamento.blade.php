{{--
    Ecrã de carregamento (Gyro Loader da Originkit), controlado por
    resources/js/carregamento.js. Começa escondido; o JS só o mostra na
    primeira visita da sessão ou quando uma página demora a abrir.
--}}
<div id="carregamento" class="carregamento" hidden role="status" aria-live="polite">
    <div data-loader class="h-56 w-56"></div>
    <span class="sr-only">A carregar…</span>
</div>
